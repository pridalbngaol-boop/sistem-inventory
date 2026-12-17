<?php

namespace App\Services;

use App\Models\Backup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BackupService
{
    // Tabel yang tidak ikut dicadangkan (sementara atau riwayat backup itu sendiri)
    private const EXCLUDE = ['backups', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    // Jumlah backup berhasil yang disimpan; yang lebih lama dihapus otomatis
    public const KEEP = 30;

    public static function dir(): string
    {
        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    public static function path(Backup $backup): string
    {
        return self::dir() . DIRECTORY_SEPARATOR . basename($backup->filename); // basename: cegah path traversal
    }

    // Buat backup baru dan catat hasilnya (berhasil atau gagal)
    public static function run(string $type = 'manual', ?int $userId = null): Backup
    {
        $name = 'backup_' . now()->format('Ymd_His') . '.sql';
        $path = self::dir() . DIRECTORY_SEPARATOR . $name;

        try {
            self::dump($path);

            $backup = Backup::create([
                'filename' => $name, 'size' => filesize($path), 'type' => $type,
                'status' => 'success', 'user_id' => $userId,
            ]);
        } catch (\Throwable $e) {
            if (is_file($path)) {
                @unlink($path);
            }

            $backup = Backup::create([
                'filename' => $name, 'size' => 0, 'type' => $type, 'status' => 'failed',
                'error' => Str::limit($e->getMessage(), 250, ''), 'user_id' => $userId,
            ]);
        }

        self::prune();
        NotificationService::backupFinished($backup);

        return $backup;
    }

    // Kembalikan database dari file backup (didahului backup pengaman)
    public static function restore(Backup $backup): void
    {
        $path = self::path($backup);
        if ($backup->status !== 'success' || !is_file($path)) {
            throw new \RuntimeException('File backup tidak ditemukan.');
        }

        $safety = self::run('pre_restore', auth()->id());
        if ($safety->status !== 'success') {
            throw new \RuntimeException('Gagal membuat cadangan pengaman, restore dibatalkan.');
        }

        $fh   = fopen($path, 'r');
        $stmt = '';

        // Setiap pernyataan SQL berakhir dengan ";" di akhir baris
        while (($line = fgets($fh)) !== false) {
            $trim = rtrim($line);
            if ($stmt === '' && ($trim === '' || str_starts_with($trim, '--'))) {
                continue;
            }

            $stmt .= $line;

            if (str_ends_with($trim, ';')) {
                DB::unprepared($stmt);
                $stmt = '';
            }
        }

        fclose($fh);
    }

    // Tulis seluruh tabel (struktur + isi) ke file .sql
    private static function dump(string $path): void
    {
        $pdo = DB::getPdo();
        $fh  = fopen($path, 'w');
        if (!$fh) {
            throw new \RuntimeException('Tidak dapat menulis file backup.');
        }

        fwrite($fh, "-- Backup Sistem Inventory\n-- Dibuat: " . now()->format('Y-m-d H:i:s') . "\n\n");
        fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = array_map(
            fn ($row) => array_values((array) $row)[0],
            DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")
        );

        foreach ($tables as $table) {
            if (in_array($table, self::EXCLUDE, true)) {
                continue;
            }

            $create = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
            $ddl    = $create['Create Table'] ?? array_values($create)[1];

            fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n{$ddl};\n\n");

            $cols  = null;
            $batch = [];

            foreach (DB::table($table)->cursor() as $row) {
                $row    = (array) $row;
                $cols ??= '`' . implode('`,`', array_keys($row)) . '`';
                $batch[] = '(' . implode(',', array_map(fn ($v) => self::quote($pdo, $v), $row)) . ')';

                // 100 baris per INSERT, selalu satu baris teks
                if (count($batch) >= 100) {
                    fwrite($fh, "INSERT INTO `{$table}` ({$cols}) VALUES " . implode(',', $batch) . ";\n");
                    $batch = [];
                }
            }

            if ($batch) {
                fwrite($fh, "INSERT INTO `{$table}` ({$cols}) VALUES " . implode(',', $batch) . ";\n");
            }

            fwrite($fh, "\n");
        }

        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);
    }

    private static function quote(\PDO $pdo, mixed $value): string
    {
        return match (true) {
            $value === null                    => 'NULL',
            is_bool($value)                    => (string) (int) $value,
            is_int($value), is_float($value)   => (string) $value,
            default                            => $pdo->quote((string) $value),
        };
    }

    // Hapus backup lama di luar batas KEEP
    private static function prune(): void
    {
        $old = Backup::where('status', 'success')->orderByDesc('id')->skip(self::KEEP)->take(1000)->get();

        foreach ($old as $b) {
            @unlink(self::path($b));
            $b->delete();
        }
    }
}