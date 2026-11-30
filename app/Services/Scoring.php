<?php

namespace App\Services;

class Scoring
{
    public const IRT_NOTE = 'Penilaian pada TKA resmi menggunakan metode IRT (Item Response Theory) – berdasar tingkat kesulitan soal atau pembeda, yang memerlukan banyak peserta (skala massive) agar valid. Untuk tujuan praktis dan mengakomodir jumlah peserta terbatas pada Try Out ini, maka digunakan metode skoring standar (persen benar).';

    /** Kategori capaian akademik (rentang 0–100, 2 desimal). */
    public const CATEGORIES = [
        ['min' => 85, 'label' => 'Istimewa', 'key' => 'istimewa'],
        ['min' => 70, 'label' => 'Baik', 'key' => 'baik'],
        ['min' => 55, 'label' => 'Memadai', 'key' => 'memadai'],
        ['min' => 0, 'label' => 'Kurang', 'key' => 'kurang'],
    ];

    public static function category(float|string|null $score): array
    {
        $s = (float) $score;
        foreach (self::CATEGORIES as $c) {
            if ($s >= $c['min']) {
                return $c;
            }
        }

        return self::CATEGORIES[count(self::CATEGORIES) - 1];
    }

    public static function fmt(float|string|null $score): string
    {
        return number_format((float) $score, 2, ',', '.');
    }
}
