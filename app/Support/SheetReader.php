<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

/** Membaca file Excel/CSV menjadi array baris ber-key nama kolom (header baris pertama). */
class SheetReader
{
    /** @return array<string, array<int, array<string, string>>> nama sheet (lowercase) => baris */
    public static function read(UploadedFile $file): array
    {
        $book = IOFactory::load($file->getRealPath());
        $out = [];
        foreach ($book->getWorksheetIterator() as $sheet) {
            $rows = $sheet->toArray(null, true, false, false);
            if (! $rows) {
                continue;
            }
            $head = array_map(fn ($h) => Str::snake(Str::lower(trim((string) $h))), array_shift($rows));
            $list = [];
            foreach ($rows as $i => $r) {
                if (count(array_filter($r, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $row = ['__line' => $i + 2];
                foreach ($head as $c => $h) {
                    if ($h !== '') {
                        $row[$h] = trim((string) ($r[$c] ?? ''));
                    }
                }
                $list[] = $row;
            }
            $out[Str::lower(trim($sheet->getTitle()))] = $list;
        }

        return $out;
    }
}
