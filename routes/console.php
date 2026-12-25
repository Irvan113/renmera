<?php

use App\Models\Borrower;
use App\Support\MediaFile;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('borrowers:private-photos', function () {
    $moved = 0;
    $missing = 0;
    $skipped = 0;

    Borrower::query()->each(function (Borrower $borrower) use (&$moved, &$missing, &$skipped) {
        foreach (['selfie_path', 'ktp_path'] as $column) {
            $value = $borrower->getRawOriginal($column);

            if (! $value) {
                $skipped++;

                continue;
            }

            $resolved = MediaFile::resolve($value);

            // Hanya nilai yang masih menunjuk ke disk publik yang perlu dipindah.
            if ($resolved === null || $resolved[0] !== 'public') {
                $skipped++;

                continue;
            }

            $relative = $resolved[1];

            if (! Storage::disk('public')->exists($relative)) {
                $missing++;

                continue;
            }

            Storage::disk('local')->put($relative, Storage::disk('public')->get($relative));
            Storage::disk('public')->delete($relative);

            $borrower->{$column} = $relative;
            $borrower->save();

            $moved++;
        }
    });

    $this->info("Selesai. Dipindah: {$moved}, berkas tidak ditemukan: {$missing}, dilewati: {$skipped}");
})->purpose('Pindahkan foto selfie & KTP peminjam dari folder publik ke folder privat');

// Di hosting, dijalankan oleh cron `php artisan schedule:run` tiap menit.
// Di PC, run-server.bat membuat cadangan saat server dinyalakan.
Schedule::command('cadangan:buat')->dailyAt('02:00')->withoutOverlapping();
