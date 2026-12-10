<?php

use App\Models\Category;
use Illuminate\Database\Migrations\Migration;

/**
 * SRS 6.1-d-2: kategori master terdiri dari kamera, lighting, lensa, audio,
 * lain-lain, dan paket combo.
 */
return new class extends Migration
{
    public function up(): void
    {
        $categories = [
            ['name' => 'Lain-lain', 'slug' => 'lain-lain', 'icon' => 'more_horiz', 'description' => 'Peralatan produksi lainnya', 'sort_order' => 7],
            ['name' => 'Paket Combo', 'slug' => 'paket-combo', 'icon' => 'local_mall', 'description' => 'Bundling beberapa alat', 'sort_order' => 8],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => $category['slug']],
                $category + ['is_active' => true]
            );
        }
    }

    public function down(): void
    {
        Category::whereIn('slug', ['lain-lain', 'paket-combo'])->delete();
    }
};
