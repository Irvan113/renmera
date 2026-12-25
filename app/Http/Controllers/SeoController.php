<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Disallow: /admin', '', 'Sitemap: '.route('sitemap')];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** Daftar halaman untuk Google: beranda, kategori yang berisi alat, dan semua alat aktif. */
    public function sitemap(): Response
    {
        $categories = Category::where('is_active', true)
            ->whereHas('products', fn ($query) => $query->where('is_available', true))
            ->orderBy('sort_order')
            ->pluck('slug')
            ->map(fn (string $slug) => ['url' => route('catalog.index', ['kategori' => $slug])]);

        $products = Product::where('is_available', true)
            ->orderBy('id')
            ->get(['slug', 'updated_at'])
            ->map(fn (Product $product) => [
                'url' => route('catalog.show', $product->slug),
                'updated' => $product->updated_at?->toAtomString(),
            ]);

        return response()
            ->view('sitemap', ['pages' => collect([['url' => url('/')]])->concat($categories)->concat($products)])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
