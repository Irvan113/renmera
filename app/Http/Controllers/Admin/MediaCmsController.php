<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Carousel;
use App\Models\ShopSetting;
use App\Support\ImageOptimizer;
use App\Support\MediaFile;
use App\Support\ValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MediaCmsController extends Controller
{
    private const MESSAGES = [
        'title.required' => 'Judul wajib diisi.',
        'title.max' => 'Judul maksimal 255 karakter.',
        'badge_text.max' => 'Badge maksimal 100 karakter.',
        'subtitle.max' => 'Keterangan maksimal 255 karakter.',
        'target_url.max' => 'Link tujuan maksimal 255 karakter.',
        'target_url.regex' => 'Link tujuan harus diawali / (halaman di situs ini) atau https://.',
        'logo_url.max' => 'URL logo maksimal 255 karakter.',
        'image_url.max' => 'URL gambar maksimal 255 karakter.',
        'sort_order.required' => 'Urutan wajib diisi.',
        'sort_order.integer' => 'Urutan harus berupa angka bulat.',
        'sort_order.min' => 'Urutan minimal 1.',
        'sort_order.max' => 'Urutan maksimal 999.',
        'sort_order.unique' => 'Urutan ini sudah dipakai slide lain.',
        'image.required_without' => 'Gambar banner wajib diunggah.',
        'image.image' => 'Berkas harus berupa gambar.',
        'image.mimes' => 'Foto harus berformat .jpg, .jpeg, atau .png.',
        'image.max' => 'Ukuran foto maksimal 5 MB.',
        'image.uploaded' => 'Foto gagal diunggah. Coba gunakan berkas yang lebih kecil.',
        'logo.image' => 'Logo harus berupa gambar.',
        'logo.mimes' => 'Logo harus berformat .jpg, .jpeg, atau .png.',
        'logo.max' => 'Ukuran logo maksimal 5 MB.',
        'logo.uploaded' => 'Logo gagal diunggah. Coba gunakan berkas yang lebih kecil.',
    ];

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
            'subtitle' => ['nullable', 'string', 'max:255'],
            'badge_text' => ['nullable', 'string', 'max:100'],
            'target_url' => ['nullable', ...ValidationRules::LINK],
            'image' => ['nullable', ...ValidationRules::IMAGE],
            'image_url' => ['nullable', 'string', 'max:255'],
        ], self::MESSAGES);

        $imagePath = $validated['image_url'] ?? '';
        if ($request->hasFile('image')) {
            $imagePath = ImageOptimizer::store($request->file('image'), 'carousels');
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
            'sort_order' => (int) Carousel::max('sort_order') + 1,
        ]);

        return back()->with('success', 'Slide carousel baru berhasil ditambahkan.');
    }

    /**
     * Ubah isi, gambar, dan urutan slide (SRS 4.3.12). Gambar lama dipakai terus
     * bila tidak ada gambar baru.
     */
    public function updateCarousel(Request $request, Carousel $carousel): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'badge_text' => ['nullable', 'string', 'max:100'],
            'target_url' => ['nullable', ...ValidationRules::LINK],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999', Rule::unique('carousels', 'sort_order')->ignore($carousel->id)],
            'image' => ['nullable', ...ValidationRules::IMAGE],
            'image_url' => ['nullable', 'string', 'max:255'],
        ], self::MESSAGES);

        $oldImagePath = $carousel->image_path;
        $imagePath = $validated['image_url'] ?? $oldImagePath;
        if ($request->hasFile('image')) {
            $imagePath = ImageOptimizer::store($request->file('image'), 'carousels');
        }

        $carousel->update([
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? '',
            'badge_text' => $validated['badge_text'] ?? '',
            'image_path' => $imagePath,
            'target_url' => $validated['target_url'] ?? '/katalog',
            'sort_order' => $validated['sort_order'],
        ]);

        if ($oldImagePath !== $imagePath && ! Carousel::where('image_path', $oldImagePath)->exists()) {
            MediaFile::delete($oldImagePath, 'carousels');
        }

        return back()->with('success', 'Slide carousel berhasil diperbarui.');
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

        MediaFile::delete($imagePath, 'carousels');

        return back()->with('success', 'Slide carousel berhasil dihapus.');
    }

    /**
     * Simpan atau ganti banner (slot tunggal). Banner hanya berupa gambar, tanpa
     * data teks (SRS 6.1-f-2).
     */
    public function updateBanner(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'image' => ['nullable', 'required_without:image_url', ...ValidationRules::IMAGE],
            'image_url' => ['nullable', 'string', 'max:255'],
        ], self::MESSAGES);

        $imagePath = $validated['image_url'] ?? null;
        if ($request->hasFile('image')) {
            $imagePath = ImageOptimizer::store($request->file('image'), 'banners');
        }

        // Kolom title pada tabel banners wajib terisi, jadi diisi teks kosong.
        $banner = Banner::first() ?? new Banner(['title' => '']);
        $oldImagePath = $banner->image_path;

        $banner->fill(['image_path' => $imagePath, 'is_active' => true])->save();

        if ($oldImagePath && $oldImagePath !== $imagePath) {
            MediaFile::delete($oldImagePath, 'banners');
        }

        return back()->with('success', $oldImagePath ? 'Banner berhasil diganti.' : 'Banner berhasil ditambahkan.');
    }

    /**
     * Hapus banner (SRS 4.3.13). Tanpa banner, bagiannya tidak tampil di katalog.
     */
    public function destroyBanner(): RedirectResponse
    {
        $banners = Banner::all();

        if ($banners->isEmpty()) {
            return back()->with('error', 'Belum ada banner yang bisa dihapus.');
        }

        foreach ($banners as $banner) {
            $banner->delete();
            MediaFile::delete($banner->image_path, 'banners');
        }

        return back()->with('success', 'Banner berhasil dihapus dan tidak tampil lagi di katalog.');
    }

    /**
     * Ganti Logo Toko (Penerapan Global & Konfirmasi Ganti)
     */
    public function updateLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['nullable', ...ValidationRules::IMAGE],
            'logo_url' => ['nullable', 'string', 'max:255'],
        ], self::MESSAGES);

        $logoPath = $request->input('logo_url');
        if ($request->hasFile('logo')) {
            $logoPath = ImageOptimizer::storeLogo($request->file('logo'));
        }

        if ($logoPath) {
            $oldLogo = ShopSetting::get('logo_url');

            ShopSetting::set('logo_url', $logoPath);

            if ($oldLogo && $oldLogo !== $logoPath) {
                MediaFile::delete($oldLogo, 'brand');
            }

            return back()->with('success', 'Logo toko berhasil diganti dan diperbarui di seluruh sistem.');
        }

        return back()->with('error', 'Gagal mengganti logo, tidak ada file atau URL yang dipilih.');
    }
}
