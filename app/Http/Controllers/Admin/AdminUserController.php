<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AdminUserController extends Controller
{
    public function index(): Response
    {
        $admins = User::latest()->get();

        return Inertia::render('Admin/Admins/Index', [
            'admins' => $admins,
            'max_admins' => AdminRequest::MAX_ADMINS,
        ]);
    }

    /**
     * SRS 6.1-c-3: akun yang dibuat Superadmin selalu berrole admin.
     */
    public function store(AdminRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
        ]);

        return back()->with('success', "Akun admin '{$validated['username']}' berhasil dibuat.");
    }

    /**
     * Superadmin boleh mengubah akun admin dan akunnya sendiri, bukan akun
     * Superadmin lain.
     */
    public function update(AdminRequest $request, User $user): RedirectResponse
    {
        if ($user->role === 'superadmin' && $user->id !== $request->user()->id) {
            return back()->with('error', 'Akun Superadmin lain tidak dapat diubah melalui fitur ini.');
        }

        $validated = $request->validated();

        $updateData = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
            // "Ingat sesi masuk" yang memakai password lama tidak berlaku lagi.
            $user->setRememberToken(Str::random(60));
        }

        // Role akun tidak dapat diubah menjadi superadmin melalui fitur ini.
        $user->update($updateData);

        return back()->with('success', "Akun '{$user->username}' berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        // SRS 6.1-c-4: akun Superadmin tidak dapat dihapus melalui fitur ini.
        if ($user->role === 'superadmin') {
            return back()->with('error', 'Akun Superadmin tidak dapat dihapus melalui fitur kelola admin.');
        }

        $username = $user->username;
        $user->delete();

        return back()->with('success', "Akun admin '{$username}' berhasil dihapus.");
    }
}
