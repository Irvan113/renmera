<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SuperAdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * SRS 6.1-a-7: halaman khusus Superadmin (kelola akun admin, konten toko)
     * tidak boleh dibuka oleh akun ber-role admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('admin.login');
        }

        if ($user->role !== 'superadmin') {
            abort(403, 'Halaman ini hanya dapat diakses oleh Superadmin.');
        }

        return $next($request);
    }
}
