<?php

namespace App\Http\Controllers\Admin;

use App\Exports\SheetExport;
use App\Http\Controllers\Controller;
use App\Support\SystemCheck;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/** Halaman Cek Sistem: membantu mendiagnosis server tanpa akses terminal. */
class SystemController extends Controller
{
    public function index(Request $request)
    {
        $unwritable = SystemCheck::ensureDirectories();
        $dirs = collect(SystemCheck::directories())->map(fn ($d) => [
            'path' => str_replace(base_path(), '…', $d), 'ok' => ! in_array($d, $unwritable, true),
        ]);
        $ext = collect(SystemCheck::EXTENSIONS)->map(fn ($e) => ['name' => $e, 'ok' => extension_loaded($e)]);

        $tests = [];
        if ($request->boolean('tes')) {
            $tests['Excel (.xlsx)'] = $this->attempt(function () {
                $bin = Excel::raw(new SheetExport('Tes', ['A', 'B'], [[1, 'tes']]), ExcelType::XLSX);
                if (strlen($bin) < 100) {
                    throw new \RuntimeException('File Excel yang dihasilkan kosong.');
                }

                return number_format(strlen($bin)).' byte';
            });
            $tests['PDF'] = $this->attempt(function () {
                $bin = Pdf::loadHTML('<p>Tes PDF Kaifa</p>')->output();

                return number_format(strlen($bin)).' byte';
            });
            $tests['Baca file Excel'] = $this->attempt(function () {
                $tmp = SystemCheck::tempDir().'/cek-'.uniqid().'.xlsx';
                file_put_contents($tmp, Excel::raw(new SheetExport('Tes', ['kolom'], [['isi']]), ExcelType::XLSX));
                try {
                    $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp);

                    return $book->getActiveSheet()->getCell('A2')->getValue() === 'isi' ? 'berhasil' : 'isi tidak cocok';
                } finally {
                    @unlink($tmp);
                }
            });
        }

        return view('admin.system', [
            'php' => PHP_VERSION,
            'sapi' => PHP_SAPI,
            'openBasedir' => ini_get('open_basedir') ?: '(tidak dibatasi)',
            'sysTemp' => sys_get_temp_dir(),
            'memory' => ini_get('memory_limit'),
            'uploadMax' => ini_get('upload_max_filesize'),
            'ext' => $ext,
            'dirs' => $dirs,
            'tests' => $tests,
            'log' => $this->recentErrors(),
        ]);
    }

    private function attempt(callable $fn): array
    {
        try {
            return ['ok' => true, 'message' => $fn()];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => get_class($e).': '.$e->getMessage(),
                'where' => str_replace(base_path(), '…', $e->getFile()).':'.$e->getLine()];
        }
    }

    /** Ringkasan error terbaru dari storage/logs (hanya baris judul error, tanpa stack trace panjang). */
    private function recentErrors(): array
    {
        $files = glob(storage_path('logs/laravel*.log')) ?: [];
        rsort($files);
        $out = [];
        foreach (array_slice($files, 0, 2) as $file) {
            $size = filesize($file);
            $fh = fopen($file, 'r');
            fseek($fh, max(0, $size - 200_000));
            $chunk = stream_get_contents($fh);
            fclose($fh);
            preg_match_all('/^\[(\d{4}-\d{2}-\d{2} [\d:]+)\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.{0,600})/m', $chunk, $m, PREG_SET_ORDER);
            foreach ($m as $row) {
                $out[] = ['time' => $row[1], 'level' => $row[2], 'message' => trim($row[3])];
            }
        }
        usort($out, fn ($a, $b) => strcmp($b['time'], $a['time']));

        return array_slice($out, 0, 15);
    }
}
