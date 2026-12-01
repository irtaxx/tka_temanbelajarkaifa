<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Langkah deploy untuk hosting tanpa terminal (dijalankan lewat cPanel Cron Jobs).
 * Aman dijalankan berulang: data contoh hanya diisi saat database masih kosong.
 *
 *   cd /home/USER/tka && /opt/cpanel/ea-php82/root/usr/bin/php artisan tka:deploy >> storage/logs/deploy.log 2>&1
 */
class DeployCommand extends Command
{
    protected $signature = 'tka:deploy {--tanpa-seed : Jangan isi data contoh walaupun database kosong}';

    protected $description = 'Siapkan/perbarui aplikasi di server: cek lingkungan, migrasi database, data awal, cache';

    public function handle(): int
    {
        $this->line('=== tka:deploy '.now()->format('Y-m-d H:i:s').' ===');

        // 1. Cek lingkungan
        $this->line('PHP '.PHP_VERSION.' ('.PHP_BINARY.')');
        if (version_compare(PHP_VERSION, '8.2.0', '<')) {
            $this->error('PHP minimal 8.2. Ganti path PHP di perintah cron ke versi 8.2 atau lebih baru.');

            return self::FAILURE;
        }
        $missing = array_values(array_filter(['pdo_mysql', 'mbstring', 'gd', 'zip', 'fileinfo', 'xml', 'intl'], fn ($e) => ! extension_loaded($e)));
        if ($missing) {
            $this->warn('Ekstensi PHP belum aktif: '.implode(', ', $missing).' (aktifkan di cPanel > Select PHP Version > Extensions).');
        }
        if (! config('app.key')) {
            $this->error('APP_KEY kosong. Isi APP_KEY di file .env.');

            return self::FAILURE;
        }

        // 2. Folder yang harus bisa ditulis
        foreach ([storage_path('framework/cache/data'), storage_path('framework/sessions'), storage_path('framework/views'),
            storage_path('logs'), base_path('bootstrap/cache'), public_path('uploads')] as $dir) {
            File::ensureDirectoryExists($dir, 0775);
            if (! is_writable($dir)) {
                $this->error("Folder tidak bisa ditulis: $dir (ubah permission ke 775 lewat File Manager).");

                return self::FAILURE;
            }
        }

        // 3. Database
        try {
            DB::connection()->getPdo();
            $this->line('Database terhubung: '.DB::connection()->getDatabaseName());
        } catch (Throwable $e) {
            $this->error('Gagal terhubung ke database. Periksa DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env.');
            $this->line($e->getMessage());

            return self::FAILURE;
        }
        $this->call('migrate', ['--force' => true]);

        if (! $this->option('tanpa-seed') && User::count() === 0) {
            $this->info('Database masih kosong: mengisi data contoh dan akun demo.');
            $this->call('db:seed', ['--force' => true]);
            $this->warn('Segera ganti password akun demo (admin, tentor, siswa...) setelah login.');
        } else {
            $this->line('Data sudah ada: pengisian data contoh dilewati.');
        }

        // 4. Cache (hanya di produksi supaya tidak mengganggu pengembangan lokal)
        if (app()->environment('production')) {
            $this->call('optimize:clear');
            $this->call('config:cache');
            $this->call('route:cache');
            $this->call('view:cache');
        }

        $this->info('Selesai. Aplikasi siap dipakai.');

        return self::SUCCESS;
    }
}
