<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComboPackage;
use App\Models\Product;
use App\Models\Promotion;
use App\Support\ValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    public function index(): Response
    {
        $promotions = Promotion::latest()->get();
        $combos = ComboPackage::latest()->get();
        $products = Product::where('is_available', true)->select('id', 'name', 'model_code', 'price_full_day')->get();

        return Inertia::render('Admin/Promotions/Index', [
            'promotions' => $promotions,
            'combos' => $combos,
            'products' => $products,
        ]);    }

    public function storeDiscount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'discount_percentage' => ['required', 'numeric', 'gt:0', 'max:100', 'decimal:0,2'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'applicable_product_ids' => ['nullable', 'array'],
            'applicable_product_ids.*' => ['exists:products,id'],
        ], [
            'title.max' => 'Judul diskon maksimal 50 karakter.',
            'discount_percentage.gt' => 'Besaran diskon harus lebih dari 0.',
            'discount_percentage.max' => 'Besaran diskon maksimal 100%.',
            'discount_percentage.decimal' => 'Besaran diskon maksimal 2 angka di belakang koma.',
            'valid_until.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        Promotion::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'discount_percentage' => $validated['discount_percentage'],
            'applicable_product_ids' => $validated['applicable_product_ids'] ?? null,
            'valid_from' => $validated['valid_from'] ?? null,
            'valid_until' => $validated['valid_until'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Diskon promosi berhasil ditambahkan.');
    }

    public function toggleDiscount(Promotion $promotion): RedirectResponse
    {
        $promotion->update(['is_active' => !$promotion->is_active]);
        return back()->with('success', 'Status diskon berhasil diubah.');
    }

    public function destroyDiscount(Promotion $promotion): RedirectResponse
    {
        $promotion->delete();
        return back()->with('success', 'Diskon promosi berhasil dihapus.');
    }

    public function storeCombo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'badge' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['exists:products,id'],
            'image' => ['nullable', ...ValidationRules::IMAGE],
            'image_url' => ['nullable', 'string'],
        ]);

        $imagePath = $validated['image_url'] ?? null;
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('combos', 'public');
            $imagePath = Storage::url($path);
        }

        ComboPackage::create([
            'name' => $validated['name'],
            'badge' => $validated['badge'] ?? 'Paket Kombo',
            'description' => $validated['description'] ?? '',
            'price' => $validated['price'],
            'product_ids' => $validated['product_ids'],
            'image_path' => $imagePath,
            'is_active' => true,
        ]);

        return back()->with('success', 'Paket kombo berhasil dibuat dan aktif di katalog.');
    }

    public function toggleCombo(ComboPackage $combo): RedirectResponse
    {
        $combo->update(['is_active' => !$combo->is_active]);
        return back()->with('success', 'Status paket kombo berhasil diubah.');
    }

    public function destroyCombo(ComboPackage $combo): RedirectResponse
    {
        $combo->delete();
        return back()->with('success', 'Paket kombo berhasil dihapus.');
    }
}
