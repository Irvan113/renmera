<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Kecilkan foto yang diunggah sebelum disimpan ke disk publik.
 *
 * Satu foto disimpan sebagai "<acak>-besar.webp". Tergantung foldernya, dibuat juga:
 * - "<acak>-kecil.webp"   untuk kartu katalog, keranjang, dan thumbnail;
 * - "<acak>-bagikan.jpg"  untuk pratinjau link (WhatsApp belum pasti membaca WebP).
 *
 * Kolom gambar menyimpan alamat berkas "-besar"; alamat lainnya diturunkan dari
 * namanya. Bila foto tidak bisa diolah, berkas asli disimpan apa adanya supaya
 * unggahan tidak pernah gagal hanya karena pengecilan.
 */
class ImageOptimizer
{
    private const LARGE = '-besar.webp';

    private const SMALL = '-kecil.webp';

    private const SHARE = '-bagikan.jpg';

    private const LARGE_SIZE = 1600;

    private const SMALL_SIZE = 640;

    /** Folder yang juga membutuhkan versi kecil dan versi untuk pratinjau link. */
    private const WITH_SMALL = ['products', 'combos'];

    private const WITH_SHARE = ['products', 'carousels'];

    /** Foto di atas 60 megapiksel tidak diolah karena memorinya terlalu besar. */
    private const MAX_PIXELS = 60_000_000;

    /** Simpan unggahan dan kembalikan alamatnya, misalnya /storage/products/abc-besar.webp. */
    public static function store(UploadedFile $file, string $folder): string
    {
        return self::optimize($file->getRealPath(), $folder)
            ?? self::url($file->store($folder, 'public'));
    }

    /**
     * Simpan logo toko. Formatnya tidak diubah karena logo juga dicetak di PDF.
     */
    public static function storeLogo(UploadedFile $file): string
    {
        return self::url($file->store('brand', 'public'));
    }

    /**
     * Buat versi kecil dari sebuah berkas gambar. Berkas sumber tidak diubah.
     *
     * @return string|null alamat baru, atau null bila gambar tidak bisa diolah
     */
    public static function optimize(string $source, string $folder): ?string
    {
        if (! self::isSupported()) {
            return null;
        }

        $base = $folder.'/'.Str::random(40);
        $disk = Storage::disk('public');

        try {
            $image = self::read($source);

            $files = [$base.self::LARGE => self::webp(self::fit($image, self::LARGE_SIZE))];

            if (in_array($folder, self::WITH_SMALL, true)) {
                $files[$base.self::SMALL] = self::webp(self::fit($image, self::SMALL_SIZE));
            }

            if (in_array($folder, self::WITH_SHARE, true)) {
                $files[$base.self::SHARE] = self::shareCard($image);
            }

            foreach ($files as $path => $contents) {
                if (! $disk->put($path, $contents)) {
                    throw new RuntimeException("Gagal menulis {$path}.");
                }
            }

            return self::url($base.self::LARGE);
        } catch (Throwable $e) {
            report($e);
            $disk->delete([$base.self::LARGE, $base.self::SMALL, $base.self::SHARE]);

            return null;
        }
    }

    public static function isSupported(): bool
    {
        return function_exists('imagewebp') && function_exists('imagecreatefromjpeg');
    }

    public static function isOptimized(?string $url): bool
    {
        return $url !== null && str_ends_with($url, self::LARGE);
    }

    /** Alamat versi kecil, atau alamat aslinya bila versi kecil tidak ada. */
    public static function small(?string $url): ?string
    {
        return self::variant($url, self::WITH_SMALL, self::SMALL) ?? $url;
    }

    /** Alamat gambar untuk pratinjau link, atau null bila tidak ada yang cocok. */
    public static function share(?string $url): ?string
    {
        if ($variant = self::variant($url, self::WITH_SHARE, self::SHARE)) {
            return $variant;
        }

        return preg_match('/\.(jpe?g|png)$/i', (string) $url) ? $url : null;
    }

    /**
     * Semua berkas milik satu foto, untuk dihapus bersama.
     *
     * @return array<int, string>
     */
    public static function files(string $path): array
    {
        if (! self::isOptimized($path)) {
            return [$path];
        }

        $base = substr($path, 0, -strlen(self::LARGE));

        return [$path, $base.self::SMALL, $base.self::SHARE];
    }

    /**
     * Alamat tanpa nama domain, supaya foto tetap tampil saat situs pindah dari
     * localhost ke domain sebenarnya.
     */
    public static function url(string $path): string
    {
        return '/storage/'.$path;
    }

    private static function variant(?string $url, array $folders, string $suffix): ?string
    {
        if (! self::isOptimized($url) || ! preg_match('#/storage/([^/]+)/[^/]+$#', $url, $match)) {
            return null;
        }

        return in_array($match[1], $folders, true)
            ? substr($url, 0, -strlen(self::LARGE)).$suffix
            : null;
    }

    private static function read(string $source): GdImage
    {
        [$width, $height, $type] = @getimagesize($source) ?: [0, 0, 0];

        if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
            throw new RuntimeException("Ukuran gambar tidak didukung ({$width}x{$height}).");
        }

        self::reserve($width * $height);

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            default => false,
        };

        if (! $image) {
            throw new RuntimeException('Isi gambar tidak bisa dibaca.');
        }

        if ($type === IMAGETYPE_JPEG) {
            $image = self::upright($image, self::orientation($source));
        }

        return $image;
    }

    /**
     * Sediakan memori dan waktu untuk satu foto. Kehabisan memori menghentikan PHP
     * tanpa bisa ditangkap, jadi diperiksa lebih dulu.
     */
    private static function reserve(int $pixels): void
    {
        // 4 byte per piksel, dua salinan saat foto diputar, ditambah hasil pengecilan.
        $needed = memory_get_usage(true) + $pixels * 10 + 48 * 1024 * 1024;
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limit > 0 && $limit < $needed && @ini_set('memory_limit', (string) $needed) === false) {
            throw new RuntimeException('Memori PHP tidak cukup untuk mengecilkan foto ini.');
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }
    }

    private static function fit(GdImage $image, int $max): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $max / max($width, $height));

        return self::draw($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
    }

    private static function draw(GdImage $image, int $width, int $height): GdImage
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $canvas;
    }

    private static function webp(GdImage $image): string
    {
        return self::capture(fn () => imagewebp($image, null, 82));
    }

    /** Foto utuh di tengah bidang putih 1200x630, ukuran pratinjau link yang umum. */
    private static function shareCard(GdImage $image): string
    {
        $scale = min(1200 / imagesx($image), 630 / imagesy($image));
        $width = max(1, (int) round(imagesx($image) * $scale));
        $height = max(1, (int) round(imagesy($image) * $scale));

        $canvas = imagecreatetruecolor(1200, 630);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled(
            $canvas, $image,
            intdiv(1200 - $width, 2), intdiv(630 - $height, 2), 0, 0,
            $width, $height, imagesx($image), imagesy($image),
        );

        return self::capture(fn () => imagejpeg($canvas, null, 82));
    }

    private static function capture(callable $write): string
    {
        ob_start();

        try {
            $written = $write();
        } finally {
            $contents = (string) ob_get_clean();
        }

        if (! $written || $contents === '') {
            throw new RuntimeException('Gambar gagal dibuat.');
        }

        return $contents;
    }

    /** Putar foto sesuai catatan kamera, karena catatan itu hilang setelah diolah. */
    private static function upright(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => 270,
            default => 0,
        };

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }

    /**
     * Arah foto dari data EXIF. Dibaca sendiri karena ekstensi exif sering tidak
     * aktif di Windows.
     */
    private static function orientation(string $source): int
    {
        $head = (string) file_get_contents($source, false, null, 0, 131072);
        $start = strpos($head, "Exif\0\0");

        if ($start === false) {
            return 1;
        }

        $tiff = substr($head, $start + 6);
        $little = str_starts_with($tiff, 'II');
        $number = function (int $offset, int $bytes) use ($tiff, $little): int {
            $part = substr($tiff, $offset, $bytes);

            if ($offset < 0 || strlen($part) < $bytes) {
                return 0;
            }

            return unpack($bytes === 2 ? ($little ? 'v' : 'n') : ($little ? 'V' : 'N'), $part)[1];
        };

        $directory = $number(4, 4);
        $entries = min($number($directory, 2), 200);

        for ($i = 0; $i < $entries; $i++) {
            $entry = $directory + 2 + $i * 12;

            if ($number($entry, 2) === 0x0112) {
                return $number($entry + 8, 2);
            }
        }

        return 1;
    }
}
