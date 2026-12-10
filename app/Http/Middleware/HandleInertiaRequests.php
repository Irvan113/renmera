<?php

namespace App\Http\Middleware;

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
                'name' => ShopSetting::get('shop_name', 'CinemaGear Hub'),
                'tagline' => ShopSetting::get('shop_tagline', 'Studio Rental • Jakarta Selatan'),
                'logo_url' => ShopSetting::get('logo_url', '/storage/brand/logo.svg'),
                'whatsapp_number' => ShopSetting::get('whatsapp_number', '6281234567890'),
                'phone_number' => ShopSetting::get('phone_number', '+62 812-3456-7890'),
                'instagram_account' => ShopSetting::get('instagram_account', '@cinemagear.rental'),
                'address' => ShopSetting::get('address', 'Kemang Timur, Jakarta Selatan'),
                'contact_person' => ShopSetting::get('contact_person', 'Admin CinemaGear'),
                'operational_hours' => ShopSetting::get('operational_hours', 'Senin - Minggu (08:00 - 21:00 WIB)'),
                'description' => ShopSetting::get('shop_description', 'Pusat penyewaan kamera sinema & studio gear terkalibrasi di Jakarta.'),
                'invoice_terms' => ShopSetting::get('invoice_terms', ''),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'csrf_token' => fn () => csrf_token(),
        ]);
    }
}
