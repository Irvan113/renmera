<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use App\Models\ShopSetting;
use App\Models\ProductImage;
use App\Models\Carousel;
use App\Models\Banner;
use App\Models\Partnership;
use App\Models\ComboPackage;
use App\Models\Borrower;

echo "=== SYNCING IMAGES TO LOCAL STORAGE ===\n";

// Helper function to download and save or create placeholder
function saveToStorage(string $url, string $storageSubpath, string $fallbackSvg = ''): string
{
    $publicDisk = Storage::disk('public');
    
    // Check if already exists and not empty
    if ($publicDisk->exists($storageSubpath) && $publicDisk->size($storageSubpath) > 100) {
        echo "Already exists: $storageSubpath\n";
        return Storage::url($storageSubpath);
    }

    $content = null;
    if (!empty($url) && str_starts_with($url, 'http')) {
        try {
            $response = Http::withoutVerifying()->timeout(15)->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
            ])->get($url);
            
            if ($response->successful()) {
                $content = $response->body();
                echo "Downloaded from URL: $storageSubpath (" . strlen($content) . " bytes)\n";
            } else {
                echo "HTTP Error {$response->status()} for $url\n";
            }
        } catch (\Exception $e) {
            echo "Download failed for $url: " . $e->getMessage() . "\n";
        }
    }

    if (!$content && !empty($fallbackSvg)) {
        $content = $fallbackSvg;
        echo "Used fallback SVG for: $storageSubpath\n";
    }

    if ($content) {
        $publicDisk->put($storageSubpath, $content);
        return Storage::url($storageSubpath);
    }

    return $url;
}

// 1. Logo Toko
$logoSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 100" width="400" height="100">
  <defs>
    <linearGradient id="grad1" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" style="stop-color:#f97316;stop-opacity:1" />
      <stop offset="100%" style="stop-color:#ea580c;stop-opacity:1" />
    </linearGradient>
  </defs>
  <rect x="5" y="15" width="70" height="70" rx="18" fill="url(#grad1)" />
  <circle cx="40" cy="50" r="20" fill="none" stroke="#ffffff" stroke-width="6" />
  <circle cx="40" cy="50" r="8" fill="#ffffff" />
  <rect x="52" y="24" width="10" height="6" rx="2" fill="#ffffff" />
  <text x="90" y="52" font-family="system-ui, sans-serif" font-size="28" font-weight="900" fill="#0f172a" letter-spacing="-0.5">CINEMAGEAR</text>
  <text x="92" y="74" font-family="system-ui, sans-serif" font-size="12" font-weight="700" fill="#f97316" letter-spacing="3">STUDIO RENTAL</text>
</svg>';

$logoUrl = ShopSetting::get('logo_url', '');
$localLogo = saveToStorage($logoUrl, 'brand/logo.svg', $logoSvg);
ShopSetting::set('logo_url', $localLogo);
echo "Logo updated: $localLogo\n";

// 2. Carousels
$carousels = Carousel::all();
foreach ($carousels as $idx => $c) {
    $num = $idx + 1;
    $local = saveToStorage($c->image_path, "carousels/slide-{$num}.jpg");
    $c->update(['image_path' => $local]);
    echo "Carousel #{$c->id} updated: $local\n";
}

// 3. Banner
$banner = Banner::first();
if ($banner) {
    $local = saveToStorage($banner->image_path, "banners/banner-main.jpg");
    $banner->update(['image_path' => $local]);
    echo "Banner updated: $local\n";
}

// 4. Products Images
$productImages = ProductImage::all();
foreach ($productImages as $pi) {
    $slug = $pi->product?->slug ?? "product-{$pi->product_id}";
    $local = saveToStorage($pi->image_path, "products/{$slug}-{$pi->id}.jpg");
    $pi->update(['image_path' => $local]);
    echo "ProductImage #{$pi->id} ({$slug}) updated: $local\n";
}

// 5. Combos
$combos = ComboPackage::all();
foreach ($combos as $cb) {
    $local = saveToStorage($cb->image_path, "combos/combo-{$cb->id}.jpg");
    $cb->update(['image_path' => $local]);
    echo "Combo #{$cb->id} updated: $local\n";
}

// 6. Partnerships
$partners = Partnership::all();
foreach ($partners as $p) {
    $slug = \Illuminate\Support\Str::slug($p->name);
    $ext = str_ends_with(strtolower($p->logo_path), '.png') ? 'png' : 'svg';
    $local = saveToStorage($p->logo_path, "partnerships/{$slug}.{$ext}");
    $p->update(['logo_path' => $local]);
    echo "Partnership #{$p->id} ({$p->name}) updated: $local\n";
}

// 7. Borrowers (Selfie & KTP)
$borrowers = Borrower::all();
foreach ($borrowers as $b) {
    $slug = \Illuminate\Support\Str::slug($b->name);
    $selfieLocal = saveToStorage($b->selfie_path, "borrowers/selfie-{$slug}.jpg");
    $ktpLocal = saveToStorage($b->ktp_path, "borrowers/ktp-{$slug}.jpg");
    $b->update([
        'selfie_path' => $selfieLocal,
        'ktp_path' => $ktpLocal,
    ]);
    echo "Borrower #{$b->id} ({$b->name}) updated to local storage\n";
}

echo "=== SYNC COMPLETE! ===\n";
