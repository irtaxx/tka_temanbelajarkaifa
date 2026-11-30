<?php

namespace App\Support;

use Mews\Purifier\Facades\Purifier;

class Html
{
    /** Bersihkan HTML dari editor. Kosong → null. */
    public static function clean(?string $html): ?string
    {
        $html = trim((string) $html);
        if ($html === '' || $html === '<p></p>') {
            return null;
        }
        $clean = trim(Purifier::clean($html));

        return $clean === '' ? null : $clean;
    }

    /** Teks polos (dari Excel) → HTML aman, LaTeX $...$ tetap utuh. */
    public static function fromPlain(?string $text): ?string
    {
        $text = trim((string) $text);
        if ($text === '') {
            return null;
        }
        $paras = preg_split("/\r?\n\s*\r?\n/", $text);

        return collect($paras)->map(fn ($p) => '<p>'.nl2br(e(trim($p)), false).'</p>')->implode('');
    }

    public static function isBlank(?string $html): bool
    {
        return trim(strip_tags((string) $html, '<img>')) === '';
    }
}
