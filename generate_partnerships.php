<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Storage;
use App\Models\Partnership;

$disk = Storage::disk('public');

$svgs = [
    'canon-cinema-eos' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 60" width="200" height="60">
        <text x="100" y="38" font-family="Arial, Helvetica, sans-serif" font-size="28" font-weight="900" fill="#CC0000" text-anchor="middle" letter-spacing="2">Canon</text>
        <text x="100" y="52" font-family="Arial, Helvetica, sans-serif" font-size="9" font-weight="700" fill="#64748b" text-anchor="middle" letter-spacing="3">CINEMA EOS</text>
    </svg>',
    'red-digital-cinema' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 60" width="200" height="60">
        <rect x="25" y="10" width="150" height="40" rx="4" fill="#0f172a" />
        <text x="100" y="36" font-family="Impact, Arial Black, sans-serif" font-size="24" font-weight="900" fill="#ffffff" text-anchor="middle" letter-spacing="6">R E D</text>
        <text x="100" y="47" font-family="Arial, sans-serif" font-size="7" font-weight="700" fill="#e2e8f0" text-anchor="middle" letter-spacing="2">DIGITAL CINEMA</text>
    </svg>',
    'aputure-lighting' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 60" width="200" height="60">
        <circle cx="45" cy="30" r="14" fill="#f97316" />
        <polygon points="45,18 49,26 58,26 51,32 54,41 45,35 36,41 39,32 32,26 41,26" fill="#ffffff" />
        <text x="125" y="37" font-family="system-ui, sans-serif" font-size="22" font-weight="800" fill="#0f172a" text-anchor="middle" letter-spacing="1">Aputure</text>
    </svg>',
    'dji-enterprise' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 60" width="200" height="60">
        <text x="80" y="40" font-family="Arial Black, sans-serif" font-size="34" font-weight="900" fill="#0f172a" letter-spacing="-2">DJI</text>
        <text x="145" y="28" font-family="Arial, sans-serif" font-size="9" font-weight="700" fill="#3b82f6" letter-spacing="1">ENTERPRISE</text>
        <text x="145" y="40" font-family="Arial, sans-serif" font-size="8" font-weight="600" fill="#64748b" letter-spacing="0.5">OFFICIAL RIG</text>
    </svg>',
    'tilta-armament' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 60" width="200" height="60">
        <rect x="20" y="14" width="160" height="32" rx="6" fill="#1e293b" />
        <text x="100" y="36" font-family="Arial Black, Impact, sans-serif" font-size="18" font-weight="900" fill="#ffffff" text-anchor="middle" letter-spacing="4">T I L T A</text>
        <circle cx="40" cy="30" r="3" fill="#f97316" />
        <circle cx="160" cy="30" r="3" fill="#f97316" />
    </svg>',
    'rode-microphones' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 60" width="200" height="60">
        <text x="100" y="38" font-family="Arial Black, sans-serif" font-size="28" font-weight="900" fill="#d97706" text-anchor="middle" letter-spacing="3">RØDE</text>
        <text x="100" y="50" font-family="Arial, sans-serif" font-size="8" font-weight="700" fill="#475569" text-anchor="middle" letter-spacing="2">MICROPHONES</text>
    </svg>',
    'nanlite-studio' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 60" width="200" height="60">
        <text x="100" y="38" font-family="system-ui, sans-serif" font-size="24" font-weight="900" fill="#0284c7" text-anchor="middle" letter-spacing="2">NANLITE</text>
        <text x="100" y="50" font-family="system-ui, sans-serif" font-size="8" font-weight="700" fill="#64748b" text-anchor="middle" letter-spacing="3">STUDIO LIGHTING</text>
    </svg>',
];

foreach ($svgs as $slug => $svg) {
    $filePath = "partnerships/{$slug}.svg";
    $disk->put($filePath, $svg);
    $url = Storage::url($filePath);

    // Update partnership record
    $partnership = Partnership::where('name', 'like', "%" . explode('-', $slug)[0] . "%")->first();
    if ($partnership) {
        $partnership->update(['logo_path' => $url]);
        echo "Updated {$partnership->name} -> {$url}\n";
    }
}

echo "=== ALL PARTNERSHIP LOGOS GENERATED IN STORAGE! ===\n";
