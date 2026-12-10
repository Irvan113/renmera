<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Carousel;
use App\Models\ShopSetting;
use App\Support\MediaFile;
use App\Support\ValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MediaCmsController extends Controller
{
    public function index(): Response
    {
        $carousels = Carousel::orderBy('sort_order')->get();
        $banner = Banner::first();
        $logoUrl = ShopSetting::get('logo_url');

        return Inertia::render('Admin/Media/Index', [
            'carousels' => $carousels,
            'banner' => $banner,
            'logo_url' => $logoUrl,
        ]);
    }

    /**
     * Upload Slide Carousel Baru (Maks 10 foto)
     */
    public function storeCarousel(Request $request): RedirectResponse
    {
        $count = Carousel::count();
        if ($count >= 10) {
            return back()->with('error', 'Kapasitas carousel maksimal 10 foto telah tercapai.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string'],
            'badge_text' => ['nullable', 'string', 'max:100'],
            'target_url' => ['nullable', 'string'],
            'image' => ['nullable', ...ValidationRules::IMAGE],
            'image_url' => ['nullable', 'string'],
        ]);

        $imagePath = $validated['image_url'] ?? '';
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('carousels', 'public');
            $imagePath = Storage::url($path);
        }

        if (empty($imagePath)) {
            return back()->with('error', 'File gambar slide wajib dipilih.');
        }

        Carousel::create([
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? '',
            'badge_text' => $validated['badge_text'] ?? 'Promo',
            'image_path' => $imagePath,
            'button_text' => 'Lihat Detail',
            'target_url' => $validated['target_url'] ?? '/katalog',
            'is_active' => true,
            'sort_order' => $count + 1,
        ]);

        return back()->with('success', 'Slide carousel baru berhasil ditambahkan.');
    }

    /**
     * Tarik dari Carousel (Toggle Aktif/Nonaktif Slide)
     */
    public function toggleCarousel(Carousel $carousel): RedirectResponse
    {
        $carousel->update([
            'is_active' => !$carousel->is_active,
        ]);

        $status = $carousel->is_active ? 'ditampilkan kembali' : 'ditarik dari tampilan publik';
        return back()->with('success', "Slide carousel berhasil {$status}.");
    }

    /**
     * Hapus Slide Carousel
     */
    public function destroyCarousel(Carousel $carousel): RedirectResponse
    {
        $imagePath = $carousel->image_path;
        $carousel->delete();

        MediaFile::delete($imagePath);

        return back()->with('success', 'Slide carousel berhasil dihapus.');
    }

    /**
     * Ganti Foto Banner (Slot Tunggal - 1 Foto)
     * Mengganti banner lama secara langsung
     */
    public function updateBanner(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string'],
            'button_text' => ['nullable', 'string'],
            'button_url' => ['nullable', 'string'],
            'image' => ['nullable', ...ValidationRules::IMAGE],
            'image_url' => ['nullable', 'string'],
        ]);

        $imagePath = $validated['image_url'] ?? null;
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('banners', 'public');
            $imagePath = Storage::url($path);
        }

        $banner = Banner::first();
        if (!$banner) {
            $banner = new Banner();
        }

        $oldImagePath = $banner->image_path;

        if ($imagePath) {
            $banner->image_path = $imagePath;
        }

        if (!empty($validated['title'])) {
            $banner->title = $validated['title'];
        }
        if (!empty($validated['subtitle'])) {
            $banner->subtitle = $validated['subtitle'];
        }
        if (!empty($validated['button_text'])) {
            $banner->button_text = $validated['button_text'];
        }
        if (!empty($validated['button_url'])) {
            $banner->button_url = $validated['button_url'];
        }

        $banner->is_active = true;
        $banner->save();

        if ($imagePath && $oldImagePath && $oldImagePath !== $imagePath) {
            MediaFile::delete($oldImagePath);
        }

        return back()->with('success', 'Foto banner utama berhasil diganti.');
    }

    /**
     * Ganti Logo Toko (Penerapan Global & Konfirmasi Ganti)
     */
    public function updateLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['nullable', ...ValidationRules::IMAGE],
            'logo_url' => ['nullable', 'string'],
        ]);

        $logoPath = $request->input('logo_url');
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('brand', 'public');
            $logoPath = Storage::url($path);
        }

        if ($logoPath) {
            $oldLogo = ShopSetting::get('logo_url');

            ShopSetting::set('logo_url', $logoPath);

            if ($oldLogo && $oldLogo !== $logoPath) {
                MediaFile::delete($oldLogo);
            }

            return back()->with('success', 'Logo toko berhasil diganti dan diperbarui di seluruh sistem.');
        }

        return back()->with('error', 'Gagal mengganti logo, tidak ada file atau URL yang dipilih.');
    }
}
