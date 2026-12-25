<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\BackupService;
use App\Support\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/** Periksa hal yang wajib beres sebelum situs dibuka untuk umum. */
class PeriksaSiapOnline extends Command
{
    protected $signature = 'siap:online';

    protected $description = 'Periksa apakah situs sudah aman untuk dibuka ke umum';

    /** Password dan kunci yang pernah tertulis di repo publik. */
    private const PUBLIC_PASSWORD = 'password123';

    private const PUBLIC_KEY_HASH = '6bf190544153b16c9d9cdd85a81855d1964d46a72b834e584cfbbe1227fe9a60';

    public function handle(BackupService $backup): int
    {
        $database = config('database.connections.'.config('database.default'));
        $defaultUsers = User::all()
            ->filter(fn (User $user) => Hash::check(self::PUBLIC_PASSWORD, $user->password))
            ->pluck('username');
        $latest = $backup->files()[0] ?? null;

        $checks = [
            ['APP_ENV=production', app()->isProduction(), 'Ubah APP_ENV di .env menjadi production.'],
            ['APP_DEBUG mati', ! config('app.debug'), 'Ubah APP_DEBUG di .env menjadi false.'],
            ['APP_KEY rahasia', config('app.key') && hash('sha256', (string) config('app.key')) !== self::PUBLIC_KEY_HASH, 'Jalankan: php artisan key:generate'],
            ['Alamat memakai HTTPS', str_starts_with((string) config('app.url'), 'https://'), 'Isi APP_URL di .env dengan alamat https:// situs Anda.'],
            ['Password bawaan sudah diganti', $defaultUsers->isEmpty(), 'Masih dipakai oleh: '.$defaultUsers->implode(', ').'. Ganti lewat menu Kelola Admin.'],
            ['Database memakai password sendiri', $database['driver'] === 'sqlite' || (! empty($database['password']) && $database['username'] !== 'root'), 'Pakai akun database khusus dengan password, bukan root.'],
            ['Foto bisa diakses', is_dir(public_path('storage')), 'Jalankan: php artisan storage:link'],
            ['Tampilan sudah dibangun', is_file(public_path('build/manifest.json')) && ! is_file(public_path('hot')), 'Jalankan: npm run build, lalu hapus berkas public/hot bila ada.'],
            ['Pengecilan foto aktif', ImageOptimizer::isSupported(), 'Aktifkan ekstensi gd PHP.'],
            ['Ada cadangan 2 hari terakhir', $latest && substr($latest, 9, 10) >= now()->subDays(2)->format('Y-m-d'), 'Jalankan: php artisan cadangan:buat'],
            ['Cadangan di luar folder aplikasi', ! str_starts_with(realpath($backup->directory()) ?: $backup->directory(), base_path()), 'Isi BACKUP_PATH di .env dengan folder di drive atau server lain.'],
        ];

        $failed = 0;

        foreach ($checks as [$label, $passed, $advice]) {
            $this->line(($passed ? '<info>[OK]</info>    ' : '<error>[BELUM]</error> ').$label);

            if (! $passed) {
                $failed++;
                $this->line('        '.$advice);
            }
        }

        $this->newLine();
        $failed ? $this->warn("{$failed} hal perlu dibereskan sebelum online.") : $this->info('Semua pemeriksaan lolos.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
