<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EquipmentRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Rental;
use App\Support\ImageOptimizer;
use App\Support\MediaFile;
use App\Support\ValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class GearCatalogController extends Controller
{
    public function index(Request $request): Response
    {
        ValidationRules::validateSearch($request);

        $categoryFilter = $request->query('kategori');
        $search = $request->query('search');

        $query = Product::with(['category', 'primaryImage', 'images']);

        if ($categoryFilter) {
            $query->where('category_id', $categoryFilter);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('model_code', 'like', "%{$search}%");
            });
        }

        $products = $query->latest()->paginate(10)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return Inertia::render('Admin/Catalog/Index', [
            'products' => $products,
            'categories' => $categories,
            'filters' => [
                'kategori' => $categoryFilter,
                'search' => $search,
            ],
        ]);
    }

    public function create(): Response
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return Inertia::render('Admin/Catalog/Form', [
            'categories' => $categories,
            'product' => null,
        ]);
    }

    public function store(EquipmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Nama tanpa huruf Latin menghasilkan slug kosong.
        $slug = Str::slug($validated['name']) ?: 'alat';
        $originalSlug = $slug;
        $counter = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-{$counter}";
            $counter++;
        }

        // Alat dan fotonya disimpan bersama: bila satu gagal, semuanya batal.
        DB::transaction(function () use ($request, $validated, $slug) {
            $product = Product::create([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'slug' => $slug,
                'brand' => $validated['brand'] ?? '',
                'model_code' => $validated['model_code'] ?? '',
                'specifications' => $validated['specifications'] ?? '',
                'description' => $validated['description'] ?? '',
                'price_full_day' => $validated['price_full_day'],
                'price_half_day' => $validated['price_half_day'],
                'total_stock' => $validated['total_stock'],
                'is_available' => true,
            ]);

            // Upload and handle images (up to 20 images)
            $uploadedCount = 0;

            // Handle uploaded files
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $file) {
                    if ($uploadedCount >= 20) break;
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => ImageOptimizer::store($file, 'products'),
                        'caption' => 'Foto Unit #' . ($uploadedCount + 1),
                        'is_primary' => $uploadedCount === 0,
                        'sort_order' => $uploadedCount + 1,
                    ]);
                    $uploadedCount++;
                }
            }

            // Handle direct image URLs (from media library or stitch demo)
            if ($request->filled('image_urls') && $uploadedCount < 20) {
                foreach ($request->input('image_urls') as $url) {
                    if ($uploadedCount >= 20) break;
                    if (!empty($url)) {
                        ProductImage::create([
                            'product_id' => $product->id,
                            'image_path' => $url,
                            'caption' => 'Foto Unit #' . ($uploadedCount + 1),
                            'is_primary' => $uploadedCount === 0,
                            'sort_order' => $uploadedCount + 1,
                        ]);
                        $uploadedCount++;
                    }
                }
            }
        });

        return redirect()->route('admin.catalog.index')->with('success', 'Alat berhasil ditambahkan ke katalog.');
    }

    /**
     * Admin tidak punya halaman detail alat, jadi arahkan ke form edit.
     */
    public function show(Product $product): RedirectResponse
    {
        return redirect()->route('admin.catalog.edit', $product);
    }

    public function edit(Product $product): Response
    {
        $product->load(['category', 'images']);
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return Inertia::render('Admin/Catalog/Form', [
            'categories' => $categories,
            'product' => $product,
        ]);
    }

    public function update(EquipmentRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();

        // Alat dan fotonya disimpan bersama: bila satu gagal, semuanya batal.
        DB::transaction(function () use ($request, $validated, $product) {
            $this->ensureStockCoversBookings($product, (int) $validated['total_stock']);

            $product->update([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'brand' => $validated['brand'] ?? '',
                'model_code' => $validated['model_code'] ?? '',
                'specifications' => $validated['specifications'] ?? '',
                'description' => $validated['description'] ?? '',
                'price_full_day' => $validated['price_full_day'],
                'price_half_day' => $validated['price_half_day'],
                'total_stock' => $validated['total_stock'],
                'is_available' => $request->boolean('is_available', true),
            ]);

            $currentCount = $product->images()->count();

            // Upload additional images (up to 20 total)
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    if ($currentCount >= 20) break;
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => ImageOptimizer::store($file, 'products'),
                        'caption' => 'Foto Unit #' . ($currentCount + 1),
                        'is_primary' => $currentCount === 0,
                        'sort_order' => $currentCount + 1,
                    ]);
                    $currentCount++;
                }
            }

            if ($request->filled('image_urls')) {
                foreach ($request->input('image_urls') as $url) {
                    if ($currentCount >= 20) break;
                    if (!empty($url)) {
                        ProductImage::create([
                            'product_id' => $product->id,
                            'image_path' => $url,
                            'caption' => 'Foto Unit #' . ($currentCount + 1),
                            'is_primary' => $currentCount === 0,
                            'sort_order' => $currentCount + 1,
                        ]);
                        $currentCount++;
                    }
                }
            }

            // Set primary image
            if ($request->filled('primary_image_id')) {
                ProductImage::where('product_id', $product->id)->update(['is_primary' => false]);
                ProductImage::where('id', $request->input('primary_image_id'))
                    ->where('product_id', $product->id)
                    ->update(['is_primary' => true]);
            }
        });

        return redirect()->route('admin.catalog.index')->with('success', 'Alat berhasil diperbarui.');
    }

    /**
     * Stok tidak boleh turun di bawah unit yang sudah dibooking, baik yang sedang
     * disewa maupun yang akan datang. Baris alat dikunci agar booking yang masuk
     * bersamaan ikut terhitung.
     */
    private function ensureStockCoversBookings(Product $product, int $newStock): void
    {
        $currentStock = Product::whereKey($product->id)->lockForUpdate()->firstOrFail()->total_stock;

        if ($newStock >= $currentStock) {
            return;
        }

        $booked = Rental::bookedUnits($product->id, now(), now()->addYears(100));

        if ($newStock < $booked) {
            throw ValidationException::withMessages([
                'total_stock' => "Stok tidak bisa kurang dari {$booked} unit karena sudah dibooking sebanyak itu. Selesaikan atau batalkan bookingnya dulu.",
            ]);
        }
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->rentals()->exists()) {
            return redirect()->route('admin.catalog.index')
                ->with('error', "Alat '{$product->name}' tidak dapat dihapus karena sudah memiliki riwayat peminjaman.");
        }

        // Hapus seluruh berkas foto fisik sebelum data dihapus.
        $product->load('images');

        foreach ($product->images as $image) {
            MediaFile::delete($image->image_path, 'products');
        }

        $product->delete();

        return redirect()->route('admin.catalog.index')->with('success', 'Alat berhasil dihapus dari katalog.');
    }

    public function deleteImage(ProductImage $image): RedirectResponse
    {
        $productId = $image->product_id;
        $imagePath = $image->image_path;
        $image->delete();

        MediaFile::delete($imagePath, 'products');

        // Ensure at least one image is primary if available
        $remaining = ProductImage::where('product_id', $productId)->get();
        if ($remaining->isNotEmpty() && !$remaining->where('is_primary', true)->count()) {
            $remaining->first()->update(['is_primary' => true]);
        }

        return back()->with('success', 'Foto unit berhasil dihapus.');
    }
}
