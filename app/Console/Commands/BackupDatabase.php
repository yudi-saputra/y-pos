<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Backup harian PostgreSQL (docs/04-ARCHITECTURE.md §7–8):
 * `php artisan ypos:backup-db [--keep=14] [--dir=...] [--dry-run]`
 *
 * Menjalankan `pg_dump -Fc`, menyimpan di luar webroot, lalu merotasi dump lama.
 * Dijadwalkan di routes/console.php (01:15 tiap hari).
 */
class BackupDatabase extends Command
{
    protected $signature = 'ypos:backup-db
        {--keep= : Jumlah hari retensi (default dari config backup.retention_days / 14)}
        {--dir= : Direktori tujuan (default dari config backup.dir)}
        {--dry-run : Tampilkan perintah tanpa menjalankannya}';

    protected $description = 'Backup database PostgreSQL Y-POS (pg_dump) + rotasi dump lama';

    public function handle(): int
    {
        $connection = config('database.connections.'.config('database.default'));

        if (($connection['driver'] ?? null) !== 'pgsql') {
            $this->warn('Backup ini hanya untuk PostgreSQL (driver saat ini: '.($connection['driver'] ?? 'unknown').').');

            return self::SUCCESS;
        }

        // Dibaca via config() supaya tetap jalan setelah `php artisan config:cache`.
        $dir = (string) ($this->option('dir') ?: config('backup.dir') ?: storage_path('app/backups'));
        $keep = (int) ($this->option('keep') ?: config('backup.retention_days', 14));
        $stamp = now()->format('Ymd-His');
        $file = rtrim($dir, '/\\').DIRECTORY_SEPARATOR.'ypos-'.$stamp.'.dump';

        $command = [
            'pg_dump',
            '--host='.$connection['host'],
            '--port='.$connection['port'],
            '--username='.$connection['username'],
            '--dbname='.$connection['database'],
            '--format=custom',
            '--no-owner',
            '--no-privileges',
            '--file='.$file,
        ];

        if ($this->option('dry-run')) {
            $this->line(implode(' ', $command));

            return self::SUCCESS;
        }

        File::ensureDirectoryExists($dir, 0700);

        $process = new Process($command, null, [
            // Password dikirim lewat env proses, bukan argumen (tidak muncul di `ps`).
            'PGPASSWORD' => (string) $connection['password'],
        ]);
        $process->setTimeout(3600);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error('pg_dump gagal: '.trim($process->getErrorOutput() ?: $process->getOutput()));

            return self::FAILURE;
        }

        @chmod($file, 0600);

        $this->info('Backup dibuat: '.$file.' ('.number_format(filesize($file) / 1024, 1).' KB)');

        // Rotasi: hapus dump lebih tua dari $keep hari.
        $cutoff = now()->subDays($keep)->getTimestamp();
        $removed = 0;

        foreach (File::glob(rtrim($dir, '/\\').DIRECTORY_SEPARATOR.'ypos-*.dump') as $old) {
            if (File::lastModified($old) < $cutoff) {
                File::delete($old);
                $removed++;
            }
        }

        $this->info("Rotasi selesai: {$removed} dump lama dihapus (retensi {$keep} hari).");

        return self::SUCCESS;
    }
}
