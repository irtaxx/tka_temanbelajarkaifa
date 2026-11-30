<?php

/*
 * Sanitasi HTML dari editor soal/stimulus/pembahasan.
 * Hanya tag yang dibutuhkan soal TKA yang diizinkan (teks, daftar, tabel, gambar).
 */
return [
    'encoding' => 'UTF-8',
    'finalize' => true,
    'ignoreNonStrings' => false,
    'cachePath' => storage_path('app/purifier'),
    'cacheFileMode' => 0755,
    'settings' => [
        'default' => [
            'HTML.Doctype' => 'HTML 4.01 Transitional',
            'HTML.Allowed' => 'p,br,strong,b,em,i,u,s,sub,sup,code,blockquote,h3,h4,ul,ol,li,'
                .'table,thead,tbody,tr,th[colspan|rowspan],td[colspan|rowspan],'
                .'img[src|alt|width|height],span,div,hr',
            'CSS.AllowedProperties' => '',
            'AutoFormat.AutoParagraph' => false,
            'AutoFormat.RemoveEmpty' => false,
            'URI.AllowedSchemes' => ['http' => true, 'https' => true],
            'Attr.AllowedFrameTargets' => [],
        ],
        'custom_definition' => [
            'id' => 'tka-html',
            'rev' => 1,
            'debug' => false,
            'elements' => [],
            'attributes' => [],
        ],
        'custom_attributes' => [],
        'custom_elements' => [],
    ],
];
