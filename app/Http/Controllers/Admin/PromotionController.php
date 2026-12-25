<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComboPackage;
use App\Models\Product;
use App\Models\Promotion;
use App\Support\ImageOptimizer;
use App\Support\ValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    public function index(): Response
    {
        $promotions = Promotion::latest()->get();
        $combos = ComboPackage::latest()->get();
        $products = Product::where('is_available', true)->select('id', 'name', 'model_code', 'price_full_day')->get();

        // Alat nonaktif yang masih dipakai promo tetap harus terlihat di form ubah.
        $promoProducts = Product::where('is_available', false)
            ->whereIn('id', $promotions->pluck('applicable_product_ids')->flatten()->filter()->unique())
            ->get(['id', 'name']);

        return Inertia::render('Admin/Promotions/Index', [
            'promotions' => $promotions,
            'combos' => $combos,
            'products' => $products,
            'promo_products' => $promoProducts,
            // Promo lama yang masih bentrok, agar bisa dibereskan dari daftar.
            'promo_conflicts' => (object) $promotions->where('is_active', true)
                ->mapWithKeys(fn (Promotion $promotion) => [$promotion->id => $promotion->findConflict()?->title])
                ->filter()
                ->all(),
        ]);    }

    public function storeDiscount(Request $request): RedirectResponse
    {
        $promotion = new Promotion([...$this->discountData($request), 'is_active' => true]);
        $this->rejectConflict($promotion);
        $promotion->save();

        return back()->with('success', 'Diskon promosi berhasil ditambahkan.');
    }

    /**
     * Ubah judul, besaran, periode, dan alat pada diskon (SRS 4.3.11). Invoice yang
     * sudah terbit tidak ikut berubah.
     */
    public function updateDiscount(Request $request, Promotion $promotion): RedirectResponse
    {
        $promotion->fill($this->discountData($request));

        if ($promotion->is_active) {
            $this->rejectConflict($promotion);
        }

        $promotion->save();

        return back()->with('success', 'Diskon promosi berhasil diperbarui.');
    }

    public function toggleDiscount(Promotion $promotion): RedirectResponse
    {
        if (! $promotion->is_active) {
            if (! $promotion->valid_from || ! $promotion->valid_until) {
                return back()->with('error', "Diskon '{$promotion->title}' belum punya tanggal mulai dan selesai. Isi dulu lewat tombol ubah.");
            }

            if ($conflict = $promotion->findConflict()) {
                return back()->with('error', $this->conflictMessage($conflict));
            }
        }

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
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', ValidationRules::MAX_PRICE],
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['exists:products,id'],
            'image' => ['nullable', ...ValidationRules::IMAGE],
            'image_url' => ['nullable', 'string', 'max:255'],
        ], [
            'name.max' => 'Nama paket maksimal 255 karakter.',
            'badge.max' => 'Badge maksimal 100 karakter.',
            'description.max' => 'Deskripsi maksimal 5.000 karakter.',
            'price.max' => ValidationRules::MAX_PRICE_MESSAGE,
            'image_url.max' => 'URL gambar maksimal 255 karakter.',
        ]);

        $imagePath = $validated['image_url'] ?? null;
        if ($request->hasFile('image')) {
            $imagePath = ImageOptimizer::store($request->file('image'), 'combos');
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

    /**
     * SRS 6.1-d-8: satu alat maksimal punya satu diskon yang sedang berlaku.
     */
    private function rejectConflict(Promotion $promotion): void
    {
        if ($conflict = $promotion->findConflict()) {
            throw ValidationException::withMessages([
                'applicable_product_ids' => $this->conflictMessage($conflict),
            ]);
        }
    }

    private function conflictMessage(Promotion $conflict): string
    {
        return "Bentrok dengan diskon aktif '{$conflict->title}' pada alat dan periode yang sama. "
            .'Ubah tanggal atau alatnya, atau nonaktifkan diskon itu dulu.';
    }

    /**
     * Validasi isian diskon, dipakai saat menambah dan mengubah (SRS 6.1-e).
     */
    private function discountData(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'discount_percentage' => ['required', 'numeric', 'gt:0', 'max:100', 'decimal:0,2'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:valid_from'],
            'applicable_product_ids' => ['nullable', 'array'],
            'applicable_product_ids.*' => ['exists:products,id'],
        ], [
            'title.max' => 'Judul diskon maksimal 50 karakter.',
            'discount_percentage.gt' => 'Besaran diskon harus lebih dari 0.',
            'discount_percentage.max' => 'Besaran diskon maksimal 100%.',
            'discount_percentage.decimal' => 'Besaran diskon maksimal 2 angka di belakang koma.',
            'title.required' => 'Judul diskon wajib diisi.',
            'discount_percentage.required' => 'Besaran diskon wajib diisi.',
            'description.max' => 'Keterangan maksimal 500 karakter.',
            'applicable_product_ids.*.exists' => 'Salah satu alat yang dipilih sudah dihapus. Muat ulang halaman, lalu pilih alatnya lagi.',
            'valid_from.required' => 'Tanggal mulai wajib diisi.',
            'valid_until.required' => 'Tanggal selesai wajib diisi.',
            'valid_until.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        return [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'discount_percentage' => $validated['discount_percentage'],
            'applicable_product_ids' => $validated['applicable_product_ids'] ?? null,
            'valid_from' => $validated['valid_from'],
            'valid_until' => $validated['valid_until'],
        ];
    }
}
