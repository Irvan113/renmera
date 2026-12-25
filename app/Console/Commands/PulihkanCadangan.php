<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;

class PulihkanCadangan extends Command
{
    protected $signature = 'cadangan:pulihkan {berkas? : Nama berkas cadangan database}';

    protected $description = 'Kembalikan database dan foto dari cadangan';

    public function handle(BackupService $backup): int
    {
        $files = $backup->files();

        if (! $files) {
            $this->error('Belum ada cadangan di '.$backup->directory());

            return self::FAILURE;
        }

        $name = $this->argument('berkas') ?? $this->choice('Pilih cadangan', $files, 0);

        if (! in_array($name, $files, true)) {
            $this->error("Cadangan {$name} tidak ditemukan.");

            return self::FAILURE;
        }

        if (! $this->confirm("Seluruh isi database sekarang akan diganti dengan {$name}. Lanjutkan?")) {
            $this->line('Dibatalkan. Tidak ada yang berubah.');

            return self::SUCCESS;
        }

        try {
            // Keadaan sekarang disimpan dulu, supaya pemulihan yang salah pilih bisa dibatalkan.
            $safety = $backup->create(prune: false)['file'];
            $this->line("Keadaan sebelum pemulihan disimpan sebagai {$safety}.");

            $photos = $backup->restore($name);
        } catch (Throwable $e) {
            report($e);
            $this->error('Pemulihan GAGAL: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Database dipulihkan dari {$name}, {$photos} foto yang hilang dikembalikan.");

        return self::SUCCESS;
    }
}
