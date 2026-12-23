<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partnership;
use App\Support\MediaFile;
use App\Support\ValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PartnershipController extends Controller
{
    public function index(): Response
    {
        $partnerships = Partnership::orderBy('sort_order')->get();

        return Inertia::render('Admin/Partnerships/Index', [
            'partnerships' => $partnerships,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $count = Partnership::count();
        if ($count >= 20) {
            return back()->with('error', 'Kapasitas partnership maksimal 20 logo telah tercapai.');
        }

        $validated = $this->validatePartner($request);

        $logoPath = $validated['logo_url'] ?? '';
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('partnerships', 'public');
            $logoPath = Storage::url($path);
        }

        if (empty($logoPath)) {
            return back()->with('error', 'Logo partner wajib diupload atau dimasukkan.');
        }

        Partnership::create([
            'name' => $validated['name'],
            'logo_path' => $logoPath,
            'target_url' => $validated['target_url'] ?? '#',
            'sort_order' => (int) Partnership::max('sort_order') + 1,
        ]);

        return back()->with('success', "Partnership '{$validated['name']}' berhasil ditambahkan.");
    }

    /**
     * Ubah nama, logo, dan link partner (SRS 4.3.15). Logo lama dipakai terus bila
     * tidak ada logo baru.
     */
    public function update(Request $request, Partnership $partnership): RedirectResponse
    {
        $validated = $this->validatePartner($request);

        $oldLogoPath = $partnership->logo_path;
        $logoPath = $validated['logo_url'] ?? $oldLogoPath;
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('partnerships', 'public');
            $logoPath = Storage::url($path);
        }

        $partnership->update([
            'name' => $validated['name'],
            'logo_path' => $logoPath,
            'target_url' => $validated['target_url'] ?? '#',
        ]);

        if ($oldLogoPath !== $logoPath && ! Partnership::where('logo_path', $oldLogoPath)->exists()) {
            MediaFile::delete($oldLogoPath, 'partnerships');
        }

        return back()->with('success', "Partnership '{$validated['name']}' berhasil diperbarui.");
    }

    public function destroy(Partnership $partnership): RedirectResponse
    {
        $name = $partnership->name;
        $logoPath = $partnership->logo_path;
        $partnership->delete();

        MediaFile::delete($logoPath, 'partnerships');

        return back()->with('success', "Partnership '{$name}' berhasil dihapus.");
    }

    private function validatePartner(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'target_url' => ['nullable', 'url', 'max:255'],
            'logo' => ['nullable', ...ValidationRules::IMAGE],
            'logo_url' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama partner wajib diisi.',
            'name.max' => 'Nama partner maksimal 50 karakter.',
            'target_url.url' => 'Link partner harus berupa URL lengkap, misalnya https://contoh.com.',
            'target_url.max' => 'Link partner maksimal 255 karakter.',
            'logo.image' => 'Logo partner harus berupa gambar.',
            'logo.uploaded' => 'Logo gagal diunggah. Coba gunakan berkas yang lebih kecil.',
            'logo.mimes' => 'Logo partner harus berformat .jpg, .jpeg, atau .png.',
            'logo.max' => 'Ukuran logo partner maksimal 5 MB.',
            'logo_url.max' => 'URL logo maksimal 255 karakter.',
        ]);
    }
}
