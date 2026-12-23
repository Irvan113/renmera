<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Carousel;
use App\Models\Category;
use App\Models\ComboPackage;
use App\Models\Partnership;
use App\Models\Product;
use App\Models\Promotion;
use App\Support\ValidationRules;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    /**
     * Halaman Utama / Katalog Publik
     * Tanpa login/sign up
     */
    public function index(Request $request): Response
    {
        ValidationRules::validateSearch($request);

        $selectedCategory = $request->query('kategori');
        $searchQuery = $request->query('search');
        $searchQuery = is_string($searchQuery) ? trim($searchQuery) : null;
        $sortBy = $request->query('sort', 'latest');

        // Query Products
        $query = Product::with(['category', 'primaryImage']);

        if ($selectedCategory && $selectedCategory !== 'all') {
            $query->whereHas('category', function ($q) use ($selectedCategory) {
                $q->where('slug', $selectedCategory);
            });
        }

        if ($searchQuery) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('name', 'like', "%{$searchQuery}%")
                  ->orWhere('brand', 'like', "%{$searchQuery}%")
                  ->orWhere('description', 'like', "%{$searchQuery}%")
                  ->orWhere('specifications', 'like', "%{$searchQuery}%");
            });
        }

        // Sorting
        match ($sortBy) {
            'price_low' => $query->orderBy('price_full_day', 'asc'),
            'price_high' => $query->orderBy('price_full_day', 'desc'),
            'name_asc' => $query->orderBy('name', 'asc'),
            default => $query->latest(),
        };

        $products = $query->get();

        // Data Pelengkap Beranda
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        $carousels = Carousel::where('is_active', true)->orderBy('sort_order')->limit(10)->get();
        $banner = Banner::where('is_active', true)->first();
        $partnerships = Partnership::orderBy('sort_order')->limit(20)->get();
        $activeCombos = ComboPackage::where('is_active', true)->get()
            ->filter(fn ($combo) => !empty($combo->product_ids))
            ->values();

        // SRS 4.3.1: beranda menampilkan diskon promosi toko yang sedang berlaku.
        $promotions = Promotion::currentlyActive()->latest()->get();

        return Inertia::render('Catalog/Index', [
            'products' => $products,
            'categories' => $categories,
            'carousels' => $carousels,
            'banner' => $banner,
            'partnerships' => $partnerships,
            'combos' => $activeCombos,
            'promotions' => $promotions,
            'filters' => [
                'kategori' => $selectedCategory,
                'search' => $searchQuery,
                'sort' => $sortBy,
            ],
        ]);
    }

    /**
     * Halaman Detail Barang
     * Carousel & banner menghilang digantikan detail barang.
     */
    public function show(string $slug): Response
    {
        $product = Product::with(['category', 'images'])
            ->where('slug', $slug)
            ->firstOrFail();

        // Rekomendasi peralatan lainnya (kategori sama atau populer)
        $recommendations = Product::with(['category', 'primaryImage'])
            ->where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->limit(4)
            ->get();

        if ($recommendations->count() < 4) {
            $extra = Product::with(['category', 'primaryImage'])
                ->where('id', '!=', $product->id)
                ->whereNotIn('id', $recommendations->pluck('id'))
                ->limit(4 - $recommendations->count())
                ->get();
            $recommendations = $recommendations->concat($extra);
        }

        // Active promotions that apply to this equipment (SRS 6.1-d-8).
        $activePromotions = Promotion::currentlyActive()
            ->get()
            ->filter(fn ($promotion) => $promotion->appliesTo($product->id))
            ->values();

        $partnerships = Partnership::orderBy('sort_order')->limit(20)->get();

        return Inertia::render('Catalog/Show', [
            'product' => $product,
            'recommendations' => $recommendations,
            'promotions' => $activePromotions,
            'partnerships' => $partnerships,
        ]);
    }

    /**
     * Halaman Isi Keranjang & Salin Format WA
     */
    public function cart(): Response
    {
        $partnerships = Partnership::orderBy('sort_order')->limit(20)->get();

        // Untuk perkiraan potongan; urutannya sama dengan InvoiceService::promoDiscount.
        $promotions = Promotion::currentlyActive()->orderByDesc('discount_percentage')->orderBy('id')->get()
            ->map(fn (Promotion $promo) => [
                'percentage' => (float) $promo->discount_percentage,
                'product_ids' => array_map('intval', $promo->applicable_product_ids ?? []),
            ]);

        return Inertia::render('Catalog/Cart', [
            'partnerships' => $partnerships,
            'promotions' => $promotions,
        ]);
    }
}
