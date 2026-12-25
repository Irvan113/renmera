<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;

class BuatCadangan extends Command
{
    protected $signature = 'cadangan:buat {--harian : Lewati bila hari ini sudah ada cadangan}';

    protected $description = 'Cadangkan database dan foto';

    public function handle(BackupService $backup): int
    {
        if ($this->option('harian') && $backup->hasBackupToday()) {
            $this->info('Cadangan hari ini sudah ada.');

            return self::SUCCESS;
        }

        try {
            $result = $backup->create();
        } catch (Throwable $e) {
            report($e);
            $this->error('Cadangan GAGAL dibuat: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Cadangan {$result['file']} dibuat, {$result['photos']} foto baru disalin.");
        $this->line('Lokasi: '.$backup->directory());

        return self::SUCCESS;
    }
}
