<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Artefak Milestone 7 — Deploy VPS (docs/07-DEPLOY.md).
 * Memastikan konfigurasi server, skrip, dan command backup konsisten dengan repo.
 */
class DeployTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // deploy/ dan docs/ hanya disimpan lokal, tidak ikut di repo.
        if (! is_dir(base_path('deploy')) || ! is_dir(base_path('docs'))) {
            $this->markTestSkipped('Folder deploy/ atau docs/ tidak tersedia.');
        }
    }

    public function test_deploy_artifacts_exist(): void
    {
        $files = [
            'deploy/nginx/ypos.conf',
            'deploy/php-fpm/ypos.conf',
            'deploy/systemd/ypos-queue.service',
            'deploy/deploy.sh',
            'deploy/backup/backup-db.sh',
            'deploy/env.production.example',
            'docs/07-DEPLOY.md',
        ];

        foreach ($files as $file) {
            $this->assertFileExists(base_path($file), "Artefak deploy hilang: {$file}");
        }
    }

    public function test_nginx_vhost_serves_laravel_and_forces_https(): void
    {
        $conf = (string) file_get_contents(base_path('deploy/nginx/ypos.conf'));

        $this->assertStringContainsString('root /var/www/ypos/public;', $conf);
        $this->assertStringContainsString('return 301 https://$host$request_uri;', $conf);
        $this->assertStringContainsString('fastcgi_pass unix:/run/php/php8.4-fpm-ypos.sock;', $conf);
        $this->assertStringContainsString('try_files $uri $uri/ /index.php?$query_string;', $conf);
        // Dotfile (.env, .git) tidak boleh tersaji.
        $this->assertStringContainsString('location ~ /\\.(?!well-known)', $conf);
        // Header keamanan.
        $this->assertStringContainsString('X-Content-Type-Options', $conf);
        $this->assertStringContainsString('Strict-Transport-Security', $conf);
        // Cache khusus PWA & aset build.
        $this->assertStringContainsString('location = /sw.js', $conf);
        $this->assertStringContainsString('location /build/', $conf);
    }

    public function test_queue_worker_service_uses_database_queue_and_restarts(): void
    {
        $unit = (string) file_get_contents(base_path('deploy/systemd/ypos-queue.service'));

        $this->assertStringContainsString('ExecStart=/usr/bin/php /var/www/ypos/artisan queue:work database', $unit);
        $this->assertStringContainsString('Restart=always', $unit);
        $this->assertStringContainsString('User=ypos', $unit);
        $this->assertStringContainsString('WorkingDirectory=/var/www/ypos', $unit);
    }

    public function test_backup_artifacts_are_configured(): void
    {
        $bash = (string) file_get_contents(base_path('deploy/backup/backup-db.sh'));
        $this->assertStringContainsString('pg_dump', $bash);
        $this->assertStringContainsString('BACKUP_RETENTION_DAYS', $bash);
        $this->assertStringContainsString('find "$BACKUP_DIR" -name \'ypos-*.dump\'', $bash);

        $command = (string) file_get_contents(base_path('app/Console/Commands/BackupDatabase.php'));
        $this->assertStringContainsString('ypos:backup-db', $command);
        $this->assertStringContainsString('pg_dump', $command);
        $this->assertStringContainsString('PGPASSWORD', $command);

        $console = (string) file_get_contents(base_path('routes/console.php'));
        $this->assertStringContainsString("Schedule::command('ypos:backup-db')", $console);
        $this->assertStringContainsString('dailyAt', $console);

        // Nilai backup dibaca via config (aman setelah config:cache, env() jadi null di produksi).
        $config = (string) file_get_contents(base_path('config/backup.php'));
        $this->assertStringContainsString('retention_days', $config);
        $this->assertStringContainsString("env('BACKUP_DIR'", $config);
        $this->assertStringContainsString("env('BACKUP_RETENTION_DAYS'", $config);
        $this->assertStringNotContainsString("env('BACKUP_DIR'", $command);
        $this->assertStringContainsString("config('backup.dir')", $command);
        $this->assertStringContainsString("config('backup.retention_days'", $command);
    }

    public function test_production_env_example_locks_down_defaults(): void
    {
        $env = (string) file_get_contents(base_path('deploy/env.production.example'));

        $this->assertStringContainsString('APP_ENV=production', $env);
        $this->assertStringContainsString('APP_DEBUG=false', $env);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE=true', $env);
        $this->assertStringContainsString('QUEUE_CONNECTION=database', $env);
        $this->assertStringContainsString('SANCTUM_STATEFUL_DOMAINS=', $env);

        // Password DB harus placeholder, bukan nilai asli.
        preg_match('/^DB_PASSWORD=(.*)$/m', $env, $match);
        $this->assertNotSame('', trim($match[1] ?? ''));
        $this->assertStringContainsString('GANTI', $match[1]);
    }

    public function test_health_endpoint_is_reachable(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_backup_command_is_registered_and_validates_driver(): void
    {
        // Test suite memakai sqlite → command harus melewati (SUCCESS) dengan peringatan, bukan error.
        $this->artisan('ypos:backup-db')
            ->expectsOutputToContain('hanya untuk PostgreSQL')
            ->assertExitCode(0);
    }

    public function test_deploy_script_runs_release_steps(): void
    {
        $script = (string) file_get_contents(base_path('deploy/deploy.sh'));

        foreach ([
            'artisan down',
            'composer install --no-dev',
            'npm ci',
            'npm run build',
            'artisan migrate --force',
            'artisan config:cache',
            'artisan route:cache',
            'artisan view:cache',
            'systemctl restart ypos-queue',
            'artisan up',
        ] as $step) {
            $this->assertStringContainsString($step, $script, "Langkah deploy hilang: {$step}");
        }
    }

    public function test_deploy_docs_cover_smoke_test_checklist(): void
    {
        $docs = (string) file_get_contents(base_path('docs/07-DEPLOY.md'));

        $this->assertStringContainsString('Nginx', $docs);
        $this->assertStringContainsString('queue:work', $docs);
        $this->assertStringContainsString('schedule:run', $docs);
        $this->assertStringContainsString('Smoke test produksi', $docs);
        $this->assertStringContainsString('pg_restore', $docs);
    }
}
