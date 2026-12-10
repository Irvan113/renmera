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

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'target_url' => ['nullable', 'url'],
            'logo' => ['nullable', ...ValidationRules::IMAGE],
            'logo_url' => ['nullable', 'string'],
        ], [
            'name.max' => 'Nama partner maksimal 50 karakter.',
            'logo.mimes' => 'Logo partner harus berformat .jpg, .jpeg, atau .png.',
            'logo.max' => 'Ukuran logo partner maksimal 5 MB.',
        ]);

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
            'sort_order' => $count + 1,
        ]);

        return back()->with('success', "Partnership '{$validated['name']}' berhasil ditambahkan.");
    }

    public function destroy(Partnership $partnership): RedirectResponse
    {
        $name = $partnership->name;
        $logoPath = $partnership->logo_path;
        $partnership->delete();

        MediaFile::delete($logoPath);

        return back()->with('success', "Partnership '{$name}' berhasil dihapus.");
    }
}
