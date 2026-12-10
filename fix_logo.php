<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\ShopSetting;

ShopSetting::set('logo_url', '/storage/brand/logo.svg');
echo "Updated logo_url to: " . ShopSetting::get('logo_url') . "\n";
