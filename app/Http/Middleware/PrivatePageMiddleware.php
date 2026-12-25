<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman panel tidak boleh terbaca lagi lewat tombol Back setelah logout:
 * data di riwayat browser dienkripsi dan halamannya tidak disimpan browser.
 * Kuncinya dihapus oleh AuthController::logout(). Enkripsi hanya berjalan di
 * HTTPS atau alamat lokal (localhost dan 127.0.0.1).
 */
class PrivatePageMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::encryptHistory();

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
