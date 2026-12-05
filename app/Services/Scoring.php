<?php

namespace App\Services;

class Scoring
{
    public const IRT_NOTE = 'Penilaian pada TKA resmi menggunakan metode IRT (Item Response Theory) – berdasar tingkat kesulitan soal atau pembeda, yang memerlukan banyak peserta (skala massive) agar valid. Untuk tujuan praktis dan mengakomodir jumlah peserta terbatas pada Try Out ini, maka digunakan metode skoring standar (persen benar).';

    /** Nilai 0–100 dengan 2 angka di belakang koma, format Indonesia. */
    public static function fmt(float|string|null $score): string
    {
        return number_format((float) $score, 2, ',', '.');
    }
}
