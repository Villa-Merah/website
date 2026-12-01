<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Membersihkan HTML blok Gutenberg (ekspor WordPress) menjadi HTML sederhana
 * yang cocok untuk editor artikel: tanpa komentar blok, class, style, spacer,
 * dan elemen kosong.
 */
class HtmlWordpress
{
    /**
     * Atribut yang dipertahankan per tag; atribut lain dibuang.
     *
     * @var array<string, list<string>>
     */
    private const ATRIBUT = [
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'data-id'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan'],
    ];

    /**
     * @param  callable(string): ?string  $gantiGambar  URL gambar lama → URL baru (null = buang gambar).
     * @param  callable(string): ?string  $gantiTautan  URL tautan lama → URL baru (null = biarkan).
     */
    public static function bersihkan(string $html, callable $gantiGambar, callable $gantiTautan): string
    {
        $html = preg_replace('/<!--.*?-->/s', '', $html) ?? $html;

        if (trim($html) === '') {
            return '';
        }

        $dokumen = new DOMDocument;
        libxml_use_internal_errors(true);
        $dokumen->loadHTML('<?xml encoding="UTF-8"><div id="akar">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dokumen);
        $akar = $dokumen->getElementById('akar');

        foreach (iterator_to_array($xpath->query('//script|//style|//iframe|//noscript|//*[contains(@class,"wp-block-spacer")]')) as $node) {
            $node->parentNode?->removeChild($node);
        }

        foreach (iterator_to_array($xpath->query('//img')) as $gambar) {
            /** @var DOMElement $gambar */
            $baru = $gantiGambar($gambar->getAttribute('src'));

            if ($baru === null) {
                $gambar->parentNode?->removeChild($gambar);

                continue;
            }

            $gambar->setAttribute('src', $baru);
            $gambar->removeAttribute('srcset');
            $gambar->removeAttribute('sizes');
        }

        foreach (iterator_to_array($xpath->query('//a[@href]')) as $tautan) {
            /** @var DOMElement $tautan */
            $href = $tautan->getAttribute('href');

            // Tautan yang membungkus gambar ke file aslinya dibuka saja.
            if (str_contains($href, '/wp-content/uploads/') && $xpath->query('.//img', $tautan)->length > 0) {
                self::buka($tautan);

                continue;
            }

            $baru = $gantiTautan($href);
            if ($baru !== null) {
                $tautan->setAttribute('href', $baru);
            }
        }

        foreach (iterator_to_array($xpath->query('//figcaption')) as $keterangan) {
            $paragraf = $dokumen->createElement('p');
            $miring = $dokumen->createElement('em');
            while ($keterangan->firstChild) {
                $miring->appendChild($keterangan->firstChild);
            }
            $paragraf->appendChild($miring);
            $keterangan->parentNode?->parentNode?->insertBefore($paragraf, $keterangan->parentNode->nextSibling);
            $keterangan->parentNode?->removeChild($keterangan);
        }

        foreach (iterator_to_array($xpath->query('//figure|//div[not(@id="akar")]|//span|//section')) as $pembungkus) {
            self::buka($pembungkus);
        }

        foreach (iterator_to_array($xpath->query('//*')) as $elemen) {
            /** @var DOMElement $elemen */
            if ($elemen === $akar) {
                continue;
            }
            $boleh = self::ATRIBUT[$elemen->tagName] ?? [];
            foreach (iterator_to_array($elemen->attributes) as $atribut) {
                if (! in_array($atribut->name, $boleh, true)) {
                    $elemen->removeAttribute($atribut->name);
                }
            }
        }

        self::hapusKosong($xpath);

        $hasil = '';
        foreach ($akar->childNodes as $anak) {
            $hasil .= $dokumen->saveHTML($anak);
        }

        return trim(preg_replace("/\n{2,}/", "\n", $hasil) ?? $hasil);
    }

    /**
     * Ganti elemen dengan isinya.
     */
    private static function buka(DOMNode $node): void
    {
        $induk = $node->parentNode;
        if ($induk === null) {
            return;
        }
        while ($node->firstChild) {
            $induk->insertBefore($node->firstChild, $node);
        }
        $induk->removeChild($node);
    }

    /**
     * Buang elemen teks kosong (mis. <ol></ol>, <strong></strong>, <p>&nbsp;</p>) berulang sampai bersih.
     */
    private static function hapusKosong(DOMXPath $xpath): void
    {
        $kueri = '//*[self::p or self::ol or self::ul or self::li or self::strong or self::em or self::b or self::i or self::h2 or self::h3 or self::h4 or self::a or self::blockquote]'
            .'[not(.//img)][normalize-space(translate(., "'."\u{00A0}".'", " ")) = ""]';

        do {
            $kosong = iterator_to_array($xpath->query($kueri));
            foreach ($kosong as $node) {
                $node->parentNode?->removeChild($node);
            }
        } while ($kosong !== []);
    }
}
