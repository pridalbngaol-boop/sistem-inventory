<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\BackupService;
use Illuminate\Console\Command;

class RunBackup extends Command
{
    protected $signature = 'backup:run {--force : Abaikan jadwal di pengaturan}';

    protected $description = 'Backup database otomatis sesuai jadwal di Pengaturan Sistem';

    public function handle(): int
    {
        $mode = Setting::get('backup_schedule', 'daily');

        if (!$this->option('force')) {
            if ($mode === 'off') {
                $this->info('Backup otomatis dimatikan.');
                return self::SUCCESS;
            }
            if ($mode === 'weekly' && !now()->isMonday()) {
                $this->info('Jadwal mingguan: hanya berjalan hari Senin.');
                return self::SUCCESS;
            }
        }

        $backup = BackupService::run('auto');

        $backup->status === 'success'
            ? $this->info("Backup berhasil: {$backup->filename}")
            : $this->error("Backup gagal: {$backup->error}");

        return $backup->status === 'success' ? self::SUCCESS : self::FAILURE;
    }
}