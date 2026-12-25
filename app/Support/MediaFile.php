<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Helper untuk menangani berkas media yang disimpan di dua disk berbeda.
 *
 * - Disk "public"  : gambar katalog, carousel, banner, logo, partnership, kombo.
 * - Disk "local"   : foto selfie & KTP peminjam (folder privat, hanya bisa
 *                    dibuka lewat route ber-autentikasi).
 *
 * Nilai lama masih tersimpan sebagai URL "/storage/..." sehingga helper ini
 * tetap bisa menghapus berkas lama tersebut.
 */
class MediaFile
{
    /**
     * Terjemahkan nilai kolom menjadi pasangan [disk, path].
     *
     * @return array{0: string, 1: string}|null
     */
    public static function resolve(?string $value): ?array
    {
        if (! $value) {
            return null;
        }

        $value = trim($value);

        if (preg_match('#^https?://#i', $value)) {
            $path = parse_url($value, PHP_URL_PATH) ?: '';

            if (str_starts_with($path, '/storage/')) {
                return ['public', substr($path, strlen('/storage/'))];
            }

            // URL eksternal (mis. Unsplash) bukan milik kita, jangan disentuh.
            return null;
        }

        if (str_starts_with($value, '/storage/')) {
            return ['public', substr($value, strlen('/storage/'))];
        }

        // Path absolut lain (mis. /images/placeholder.svg) bukan aset upload.
        if (str_starts_with($value, '/')) {
            return null;
        }

        return ['local', ltrim($value, '/')];
    }

    /**
     * Hapus berkas fisik jika nilainya menunjuk ke aset milik aplikasi.
     *
     * Kolom gambar bisa diisi path manual, jadi berkas hanya dihapus bila berada
     * di folder milik data tersebut. Tanpa batas ini, slide carousel yang diisi
     * path berkas KTP akan ikut menghapus KTP-nya.
     */
    public static function delete(?string $value, string $folder): void
    {
        $resolved = self::resolve($value);

        if ($resolved === null) {
            return;
        }

        [$disk, $path] = $resolved;

        if (self::isInside($path, $folder) && ($disk === 'public' || $folder === 'borrowers')) {
            Storage::disk($disk)->delete(ImageOptimizer::files($path));
        }
    }

    public static function isInside(string $path, string $folder): bool
    {
        return str_starts_with($path, $folder.'/') && ! preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $path);
    }
}
