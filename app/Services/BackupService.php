<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Cadangan database dan foto, tanpa program tambahan seperti mysqldump.
 *
 * Isi folder cadangan:
 * - database-<tanggal>_<jam>.sql.gz (MySQL) atau .sqlite.gz (SQLite);
 * - foto/public dan foto/private: salinan foto. Hanya foto baru yang disalin, dan
 *   foto yang sudah dihapus dari aplikasi tetap ada di sini.
 */
class BackupService
{
    private const FILE_PATTERN = '/^database-(\d{4}-\d{2}-\d{2})_\d{6}\.(sql|sqlite)\.gz$/';

    public function directory(): string
    {
        return rtrim((string) config('backup.path'), '/\\');
    }

    /** @return array<int, string> nama berkas database, terbaru lebih dulu */
    public function files(): array
    {
        $names = array_map('basename', glob($this->directory().DIRECTORY_SEPARATOR.'database-*.gz') ?: []);
        $names = array_values(array_filter($names, fn (string $name) => preg_match(self::FILE_PATTERN, $name)));
        rsort($names);

        return $names;
    }

    public function hasBackupToday(): bool
    {
        return str_starts_with($this->files()[0] ?? '', 'database-'.now()->format('Y-m-d'));
    }

    /** @return array{file: string, photos: int} */
    public function create(bool $prune = true): array
    {
        File::ensureDirectoryExists($this->directory());

        $file = $this->backupDatabase();
        $photos = $this->copyNewFiles(storage_path('app/public'), $this->photoDirectory('public'))
            + $this->copyNewFiles(storage_path('app/private'), $this->photoDirectory('private'));

        if ($prune) {
            foreach (array_slice($this->files(), (int) config('backup.keep')) as $old) {
                File::delete($this->path($old));
            }
        }

        return ['file' => $file, 'photos' => $photos];
    }

    /**
     * Ganti seluruh isi database dengan isi cadangan, lalu kembalikan foto yang hilang.
     *
     * @return int jumlah foto yang dikembalikan
     */
    public function restore(string $name): int
    {
        if (! in_array($name, $this->files(), true)) {
            throw new RuntimeException("Cadangan {$name} tidak ditemukan.");
        }

        $isSqlite = $this->connection()->getDriverName() === 'sqlite';

        if ($isSqlite !== str_ends_with($name, '.sqlite.gz')) {
            throw new RuntimeException('Cadangan ini berasal dari jenis database yang berbeda.');
        }

        $this->verify($this->path($name));
        $isSqlite ? $this->restoreSqlite($name) : $this->restoreMysql($name);

        return $this->copyNewFiles($this->photoDirectory('public'), storage_path('app/public'), false)
            + $this->copyNewFiles($this->photoDirectory('private'), storage_path('app/private'), false);
    }

    private function backupDatabase(): string
    {
        $driver = $this->connection()->getDriverName();
        $extension = match ($driver) {
            'mysql', 'mariadb' => 'sql',
            'sqlite' => 'sqlite',
            default => throw new RuntimeException("Database {$driver} belum didukung."),
        };

        $name = 'database-'.now()->format('Y-m-d_His').".{$extension}.gz";
        $temporary = $this->path($name).'.tmp';

        // Ditulis dengan nama sementara, supaya cadangan yang terputus tidak dikira utuh.
        try {
            $extension === 'sql' ? $this->dumpMysql($temporary) : $this->dumpSqlite($temporary);
            $this->verify($temporary);

            if (! rename($temporary, $this->path($name))) {
                throw new RuntimeException('Berkas cadangan tidak bisa disimpan.');
            }
        } finally {
            File::delete($temporary);
        }

        return $name;
    }

    /** Satu perintah SQL per baris, supaya bisa dibaca kembali baris demi baris. */
    private function dumpMysql(string $target): void
    {
        $connection = $this->connection();
        $pdo = $connection->getPdo();
        $out = $this->open($target, 'wb6');

        $connection->statement("SET time_zone = '+00:00'");
        $connection->statement('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $connection->statement('START TRANSACTION WITH CONSISTENT SNAPSHOT');

        try {
            $this->write($out, "SET NAMES utf8mb4;\nSET time_zone = '+00:00';\nSET FOREIGN_KEY_CHECKS = 0;\nSET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO';\n");

            foreach ($this->tables() as $table) {
                $create = ((array) $connection->selectOne("SHOW CREATE TABLE {$this->quoteName($table)}"))['Create Table'];
                $this->write($out, "DROP TABLE IF EXISTS {$this->quoteName($table)};\n".str_replace(["\r", "\n"], ' ', $create).";\n");

                $rows = [];
                foreach ($connection->table($table)->cursor() as $row) {
                    $rows[] = '('.implode(',', array_map(
                        fn ($value) => $value === null ? 'NULL' : $pdo->quote((string) $value),
                        array_values((array) $row),
                    )).')';

                    if (count($rows) === 100) {
                        $this->writeRows($out, $table, $rows);
                        $rows = [];
                    }
                }
                $this->writeRows($out, $table, $rows);
            }

            $this->write($out, "SET FOREIGN_KEY_CHECKS = 1;\n-- selesai\n");
        } finally {
            $connection->statement('COMMIT');
            gzclose($out);
            DB::purge();
        }
    }

    private function writeRows($out, string $table, array $rows): void
    {
        if ($rows) {
            $this->write($out, "INSERT INTO {$this->quoteName($table)} VALUES ".implode(',', $rows).";\n");
        }
    }

    private function dumpSqlite(string $target): void
    {
        $copy = $target.'.db';

        try {
            $this->connection()->statement('VACUUM INTO ?', [$copy]);
            $this->pipe(fopen($copy, 'rb'), $this->open($target, 'wb6'));
        } finally {
            File::delete($copy);
        }
    }

    private function restoreMysql(string $name): void
    {
        $connection = $this->connection();
        $connection->statement('SET FOREIGN_KEY_CHECKS = 0');

        foreach ($this->tables() as $table) {
            $connection->statement("DROP TABLE IF EXISTS {$this->quoteName($table)}");
        }

        $in = $this->open($this->path($name), 'rb');

        while (($line = gzgets($in)) !== false) {
            $line = rtrim($line, "\n");

            if ($line !== '' && ! str_starts_with($line, '-- ')) {
                $connection->getPdo()->exec($line);
            }
        }

        gzclose($in);
        DB::purge();
    }

    private function restoreSqlite(string $name): void
    {
        $database = $this->connection()->getDatabaseName();
        $temporary = $database.'.tmp';
        $this->pipe($this->open($this->path($name), 'rb'), fopen($temporary, 'wb'));
        DB::purge();

        if (! rename($temporary, $database)) {
            throw new RuntimeException('Berkas database sedang dipakai. Matikan server lalu coba lagi.');
        }
    }

    /** Pastikan berkas bisa dibaca sampai habis dan tidak terpotong. */
    private function verify(string $path): void
    {
        $in = $this->open($path, 'rb');
        $tail = '';
        $size = 0;

        while (! gzeof($in)) {
            $chunk = gzread($in, 262144);

            if ($chunk === false || $chunk === '') {
                break;
            }

            $size += strlen($chunk);
            $tail = substr($tail.$chunk, -32);
            $start ??= substr($chunk, 0, 15);
        }

        gzclose($in);

        if ($size === 0 || (($start ?? '') !== 'SQLite format 3' && ! str_ends_with($tail, "-- selesai\n"))) {
            throw new RuntimeException('Berkas cadangan tidak lengkap.');
        }
    }

    /** Salin berkas yang belum ada. Dengan $refresh, berkas yang berubah disalin ulang. */
    private function copyNewFiles(string $from, string $to, bool $refresh = true): int
    {
        if (! is_dir($from)) {
            return 0;
        }

        $copied = 0;

        foreach (File::allFiles($from) as $file) {
            $target = $to.DIRECTORY_SEPARATOR.$file->getRelativePathname();

            if (is_file($target) && (! $refresh || (filesize($target) === $file->getSize() && filemtime($target) >= $file->getMTime()))) {
                continue;
            }

            File::ensureDirectoryExists(dirname($target));

            if (! copy($file->getPathname(), $target)) {
                throw new RuntimeException("Foto {$file->getRelativePathname()} gagal disalin.");
            }

            $copied++;
        }

        return $copied;
    }

    /** @return array<int, string> */
    private function tables(): array
    {
        $rows = $this->connection()->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");

        return array_map(fn ($row) => (string) array_values((array) $row)[0], $rows);
    }

    private function connection(): Connection
    {
        return DB::connection();
    }

    private function quoteName(string $name): string
    {
        return '`'.str_replace('`', '``', $name).'`';
    }

    private function path(string $name): string
    {
        return $this->directory().DIRECTORY_SEPARATOR.$name;
    }

    private function photoDirectory(string $disk): string
    {
        return $this->path('foto'.DIRECTORY_SEPARATOR.$disk);
    }

    private function open(string $path, string $mode)
    {
        return gzopen($path, $mode) ?: throw new RuntimeException("Berkas {$path} tidak bisa dibuka.");
    }

    private function write($out, string $contents): void
    {
        if (gzwrite($out, $contents) !== strlen($contents)) {
            throw new RuntimeException('Cadangan gagal ditulis. Periksa sisa ruang di drive.');
        }
    }

    private function pipe($in, $out): void
    {
        while (! feof($in)) {
            $chunk = fread($in, 262144);

            if ($chunk !== '' && fwrite($out, $chunk) !== strlen($chunk)) {
                throw new RuntimeException('Berkas gagal ditulis. Periksa sisa ruang di drive.');
            }
        }

        fclose($in);
        fclose($out);
    }
}
