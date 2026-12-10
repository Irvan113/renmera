<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\ShopSetting;
use App\Models\Banner;
use App\Models\Carousel;
use App\Models\ProductImage;
use App\Models\Partnership;
use App\Models\ComboPackage;
use App\Models\Borrower;

echo "=== DATABASE IMAGE PATHS ===\n";
echo "Logo: " . ShopSetting::get('logo_url') . "\n";
echo "Banner: " . Banner::first()?->image_path . "\n";
echo "Carousels: " . Carousel::pluck('image_path')->join(', ') . "\n";
echo "Product Images:\n - " . ProductImage::pluck('image_path')->join("\n - ") . "\n";
echo "Partnerships:\n - " . Partnership::pluck('logo_path')->join("\n - ") . "\n";
echo "Combo: " . ComboPackage::first()?->image_path . "\n";
echo "Borrowers Selfie:\n - " . Borrower::pluck('selfie_path')->join("\n - ") . "\n";
echo "Borrowers KTP:\n - " . Borrower::pluck('ktp_path')->join("\n - ") . "\n";
