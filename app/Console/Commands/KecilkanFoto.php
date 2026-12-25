<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\Carousel;
use App\Models\ComboPackage;
use App\Models\Partnership;
use App\Models\ProductImage;
use App\Models\ShopSetting;
use App\Support\ImageOptimizer;
use App\Support\MediaFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Kecilkan foto yang diunggah sebelum pengecilan otomatis ada. Aman dijalankan
 * berulang: foto yang sudah kecil dilewati. Berkas asli tidak dihapus.
 */
class KecilkanFoto extends Command
{
    protected $signature = 'foto:kecilkan';

    protected $description = 'Kecilkan foto katalog, carousel, banner, paket, dan partner yang sudah ada';

    private const COLUMNS = [
        [ProductImage::class, 'image_path', 'products'],
        [Carousel::class, 'image_path', 'carousels'],
        [Banner::class, 'image_path', 'banners'],
        [ComboPackage::class, 'image_path', 'combos'],
        [Partnership::class, 'logo_path', 'partnerships'],
    ];

    public function handle(): int
    {
        if (! ImageOptimizer::isSupported()) {
            $this->warn('Foto belum bisa dikecilkan karena ekstensi gd PHP belum aktif.');
            $this->line('Aktifkan "extension=gd" di php.ini, lalu jalankan lagi.');

            return self::FAILURE;
        }

        $done = 0;
        $failed = 0;

        foreach (self::COLUMNS as [$model, $column, $folder]) {
            foreach ($model::query()->whereNotNull($column)->get() as $record) {
                $current = $record->{$column};
                $path = $this->localPath($current);

                if ($path === null) {
                    continue;
                }

                $new = ImageOptimizer::url($path);

                if (preg_match('/\.(jpe?g|png)$/i', $path)) {
                    $optimized = ImageOptimizer::optimize(Storage::disk('public')->path($path), $folder);
                    $optimized ? $done++ : $failed++;
                    $new = $optimized ?? $new;
                }

                if ($new !== $current) {
                    $record->update([$column => $new]);
                }
            }
        }

        // Logo tidak dikecilkan karena dicetak di PDF, hanya alamatnya yang dirapikan.
        $logo = ShopSetting::get('logo_url');

        if ($path = $this->localPath($logo)) {
            ShopSetting::set('logo_url', ImageOptimizer::url($path));
        }

        $this->info($done || $failed ? "{$done} foto dikecilkan, {$failed} gagal dan tetap memakai foto asli." : 'Semua foto sudah kecil.');

        return self::SUCCESS;
    }

    /** Lokasi berkas di disk publik, atau null bila gambar berasal dari situs lain. */
    private function localPath(?string $value): ?string
    {
        [$disk, $path] = MediaFile::resolve($value) ?? [null, null];

        return $disk === 'public' && Storage::disk('public')->exists($path) ? $path : null;
    }
}
