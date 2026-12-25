<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    /**
     * Batas percobaan login gagal berturut-turut (SRS 6.1-b-5).
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * Durasi penguncian login dalam detik (5 menit).
     */
    private const LOCKOUT_SECONDS = 300;

    /**
     * Lama "Ingat sesi masuk" dalam menit (7 hari). Tanpa pilihan itu, sesi
     * berakhir sesuai SESSION_LIFETIME (SRS 5.1.2).
     */
    private const REMEMBER_MINUTES = 7 * 24 * 60;

    public function showLogin(): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        return Inertia::render('Admin/Auth/Login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        // SRS 6.2-b-5: satu akun tidak bisa aktif dua kali pada perangkat (browser)
        // yang sama, misalnya lewat form login di tab lain yang masih terbuka.
        if ($active = Auth::user()) {
            throw ValidationException::withMessages([
                'username' => $active->username === $credentials['username']
                    ? 'Akun ini sudah aktif di perangkat ini. Muat ulang halaman untuk membuka dashboard.'
                    : "Akun '{$active->username}' masih aktif di perangkat ini. Logout dulu sebelum masuk dengan akun lain.",
            ]);
        }

        $throttleKey = $this->throttleKey($credentials['username'], $request->ip());

        // SRS 5.1.2.1-4: setelah 5 kali gagal, login dikunci sementara 5 menit.
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($throttleKey) / 60));

            throw ValidationException::withMessages([
                'username' => "Percobaan login telah melebihi batas. Silakan coba lagi dalam {$minutes} menit.",
            ]);
        }

        Auth::guard()->setRememberDuration(self::REMEMBER_MINUTES);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

        throw ValidationException::withMessages([
            'username' => 'Username atau password yang dimasukkan tidak sesuai.',
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Data panel di riwayat browser tidak bisa dibuka lagi lewat tombol Back.
        Inertia::clearHistory();

        return redirect()->route('admin.login');
    }

    private function throttleKey(string $username, ?string $ip): string
    {
        return Str::lower($username).'|'.($ip ?? 'unknown');
    }
}
