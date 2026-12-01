<?php

namespace App\Support;

/**
 * Jawaban FAQ ditulis sebagai teks biasa di admin:
 * baris berawalan "- " menjadi poin, baris kosong memisahkan paragraf.
 */
class TeksFaq
{
    public static function html(string $teks): string
    {
        $html = '';
        $paragraf = [];
        $poin = [];

        $tutup = function () use (&$html, &$paragraf, &$poin): void {
            if ($paragraf !== []) {
                $html .= '<p>'.implode('<br>', array_map('e', $paragraf)).'</p>';
                $paragraf = [];
            }
            if ($poin !== []) {
                $html .= '<ul>'.implode('', array_map(fn (string $isi): string => '<li>'.e($isi).'</li>', $poin)).'</ul>';
                $poin = [];
            }
        };

        foreach (preg_split('/\R/', trim($teks)) ?: [] as $baris) {
            $baris = trim($baris);

            if ($baris === '') {
                $tutup();
            } elseif (str_starts_with($baris, '- ')) {
                if ($paragraf !== []) {
                    $tutup();
                }
                $poin[] = trim(substr($baris, 2));
            } else {
                if ($poin !== []) {
                    $tutup();
                }
                $paragraf[] = $baris;
            }
        }

        $tutup();

        return $html;
    }

    /**
     * Versi teks polos untuk data terstruktur (schema.org FAQPage).
     */
    public static function polos(string $teks): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace("\n- ", "\n• ", $teks)) ?? $teks);
    }
}
