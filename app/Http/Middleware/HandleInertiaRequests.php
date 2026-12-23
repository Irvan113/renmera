<?php

namespace App\Http\Middleware;

use App\Models\BookingConflict;
use App\Models\ShopSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Satu query untuk semua info toko, karena dibagikan ke setiap halaman.
        $settings = ShopSetting::pluck('value', 'key');
        $shop = fn (string $key, ?string $default) => $settings->has($key) ? $settings[$key] : $default;

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'username' => $request->user()->username,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                ] : null,
            ],
            'shop' => [
                'name' => $shop('shop_name', 'CinemaGear Hub'),
                'tagline' => $shop('shop_tagline', 'Studio Rental • Jakarta Selatan'),
                'logo_url' => $shop('logo_url', '/storage/brand/logo.svg'),
                'whatsapp_number' => $shop('whatsapp_number', '6281234567890'),
                'phone_number' => $shop('phone_number', '+62 812-3456-7890'),
                'instagram_account' => $shop('instagram_account', '@cinemagear.rental'),
                'address' => $shop('address', 'Kemang Timur, Jakarta Selatan'),
                'contact_person' => $shop('contact_person', ''),
                'operational_hours' => $shop('operational_hours', 'Senin - Minggu (08:00 - 21:00 WIB)'),
                'description' => $shop('shop_description', 'Pusat penyewaan kamera sinema & studio gear terkalibrasi di Jakarta.'),
                'invoice_terms' => $shop('invoice_terms', ''),
            ],
            // Jumlah laporan bentrok yang belum ditangani, untuk penanda di menu
            // Superadmin. Penanda ini tidak boleh membuat halaman lain gagal dibuka.
            'open_conflicts' => fn () => $request->user()?->isSuperAdmin()
                ? rescue(fn () => BookingConflict::open()->count(), 0)
                : 0,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'csrf_token' => fn () => csrf_token(),
        ]);
    }
}
