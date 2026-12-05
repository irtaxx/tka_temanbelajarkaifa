<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/** Pemeriksaan lingkungan server yang dipakai halaman Cek Sistem dan perintah tka:deploy. */
class SystemCheck
{
    public const EXTENSIONS = ['pdo_mysql', 'mbstring', 'gd', 'zip', 'xml', 'xmlwriter', 'xmlreader', 'dom', 'simplexml',
        'fileinfo', 'intl', 'iconv', 'zlib', 'ctype', 'openssl'];

    /** Folder yang harus ada dan bisa ditulis aplikasi. */
    public static function directories(): array
    {
        return [
            storage_path('framework/cache/data'),
            storage_path('framework/cache/laravel-excel'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('logs'),
            storage_path('app/tmp'),
            storage_path('app/purifier'),
            storage_path('fonts'),
            base_path('bootstrap/cache'),
            public_path('uploads'),
        ];
    }

    /** Pastikan semua folder ada. Mengembalikan daftar folder yang tidak bisa ditulis. */
    public static function ensureDirectories(): array
    {
        $bad = [];
        foreach (self::directories() as $dir) {
            try {
                File::ensureDirectoryExists($dir, 0775);
            } catch (\Throwable $e) {
                // dilaporkan sebagai tidak bisa ditulis
            }
            if (! is_dir($dir) || ! is_writable($dir)) {
                $bad[] = $dir;
            }
        }

        return $bad;
    }

    public static function missingExtensions(): array
    {
        return array_values(array_filter(self::EXTENSIONS, fn ($e) => ! extension_loaded($e)));
    }

    /** Folder sementara milik aplikasi (dipakai Excel & PDF), agar tidak bergantung pada /tmp hosting. */
    public static function tempDir(): string
    {
        return storage_path('app/tmp');
    }
}
