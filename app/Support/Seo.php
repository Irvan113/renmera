<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use App\Models\ShopSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Judul, deskripsi, dan gambar halaman untuk Google dan pratinjau link WhatsApp.
 * Keduanya membaca HTML dari server, jadi data ini ditulis di app.blade.php.
 */
class Seo
{
    public static function catalog(?string $category, ?string $search, Collection $carousels): array
    {
        $shop = self::shop();
        $url = url('/');
        $description = $shop['description'];

        if ($category && $category !== 'all') {
            $url = route('catalog.index', ['kategori' => $category]);
            $name = Category::where('slug', $category)->value('name');
            $description = $name ? "Sewa {$name} di {$shop['name']}. {$description}" : $description;
        }

        return [
            'title' => 'Katalog - '.$shop['name'],
            'description' => self::text($description),
            'url' => $url,
            'image' => self::absolute(ImageOptimizer::share($carousels->first()?->image_path)),
            'type' => 'website',
            'site' => $shop['name'],
            // Hasil pencarian tidak perlu muncul di Google.
            'index' => ! $search,
            'schema' => array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'LocalBusiness',
                'name' => $shop['name'],
                'description' => self::text($shop['description']),
                'url' => url('/'),
                'image' => self::absolute($shop['logo']),
                'telephone' => $shop['phone'],
                'address' => $shop['address'],
            ]),
        ];
    }

    public static function product(Product $product): array
    {
        $shop = self::shop();
        $url = route('catalog.show', $product->slug);
        $photo = ($product->images->firstWhere('is_primary', true) ?? $product->images->first())?->image_path;
        $image = self::absolute(ImageOptimizer::share($photo));
        $price = 'Rp '.number_format((float) $product->price_full_day, 0, ',', '.');

        return [
            'title' => $product->name.' - '.$shop['name'],
            'description' => self::text("Sewa {$product->name} {$price} per 24 jam. {$product->description}"),
            'url' => $url,
            'image' => $image,
            'type' => 'product',
            'site' => $shop['name'],
            'index' => true,
            'schema' => array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product->name,
                'description' => self::text($product->description),
                'image' => $image,
                'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand] : null,
                'category' => $product->category?->name,
                'offers' => [
                    '@type' => 'Offer',
                    'url' => $url,
                    'price' => (float) $product->price_full_day,
                    'priceCurrency' => 'IDR',
                    'businessFunction' => 'http://purl.org/goodrelations/v1#LeaseOut',
                    'priceSpecification' => [
                        '@type' => 'UnitPriceSpecification',
                        'price' => (float) $product->price_full_day,
                        'priceCurrency' => 'IDR',
                        'unitCode' => 'DAY',
                    ],
                    'availability' => $product->total_stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                ],
            ]),
        ];
    }

    private static function shop(): array
    {
        $settings = ShopSetting::pluck('value', 'key');

        return [
            'name' => $settings['shop_name'] ?? config('app.name'),
            'description' => ($settings['shop_description'] ?? '') ?: ($settings['shop_tagline'] ?? ''),
            'phone' => $settings['phone_number'] ?? null,
            'address' => $settings['address'] ?? null,
            'logo' => $settings['logo_url'] ?? null,
        ];
    }

    private static function text(?string $value): string
    {
        return Str::limit(Str::squish((string) $value), 157, '...');
    }

    private static function absolute(?string $url): ?string
    {
        return $url ? url($url) : null;
    }
}
