<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Backup Database (Y-POS)
    |--------------------------------------------------------------------------
    |
    | Dibaca oleh `php artisan ypos:backup-db` (dijadwalkan di routes/console.php).
    | Nilai diambil lewat config() agar tetap bekerja setelah `config:cache`.
    |
    */

    'dir' => env('BACKUP_DIR', storage_path('app/backups')),

    // Retensi dump (hari). Dump lebih tua dari ini dihapus saat rotasi.
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 14),

];
