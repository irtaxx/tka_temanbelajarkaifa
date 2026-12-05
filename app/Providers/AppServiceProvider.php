<?php

namespace App\Providers;

use App\Support\SystemCheck;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::defaultView('pagination::tailwind');
        Paginator::defaultSimpleView('pagination::simple-tailwind');

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Excel & PDF memakai folder sementara milik aplikasi, bukan /tmp hosting
        // (di shared hosting /tmp sering dibatasi open_basedir sehingga ekspor gagal).
        $tmp = SystemCheck::tempDir();
        if (is_dir($tmp) && is_writable($tmp)) {
            config([
                'dompdf.options.temp_dir' => $tmp,
                'dompdf.options.font_cache' => storage_path('fonts'),
                'excel.temporary_files.local_path' => storage_path('framework/cache/laravel-excel'),
            ]);
            // PhpSpreadsheet memakai sys_get_temp_dir(), yang membaca TMPDIR
            @putenv('TMPDIR='.$tmp);
        }
    }
}
