<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShopInfoRequest;
use App\Models\ShopSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShopInfoController extends Controller
{
    /**
     * Halaman Kelola Info Toko (kontak, instagram, alamat, jam operasional).
     */
    public function index(): Response
    {
        return Inertia::render('Admin/ShopInfo/Index', [
            'info' => [
                'shop_name' => ShopSetting::get('shop_name', 'CinemaGear Hub'),
                'contact_person' => ShopSetting::get('contact_person', ''),
                'whatsapp_number' => ShopSetting::get('whatsapp_number', ''),
                'phone_number' => ShopSetting::get('phone_number', ''),
                'instagram_account' => ShopSetting::get('instagram_account', ''),
                'address' => ShopSetting::get('address', ''),
                'operational_hours' => ShopSetting::get('operational_hours', ''),
                'shop_description' => ShopSetting::get('shop_description', ''),
                'invoice_terms' => ShopSetting::get('invoice_terms', ''),
            ],
        ]);
    }

    public function update(ShopInfoRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        foreach ($validated as $key => $value) {
            ShopSetting::set($key, $value);
        }

        return back()->with('success', 'Info toko berhasil diperbarui dan langsung berlaku di seluruh website.');
    }
}
