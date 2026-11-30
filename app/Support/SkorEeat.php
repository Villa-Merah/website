<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Menilai kelengkapan artikel terhadap prinsip E-E-A-T (Experience, Expertise,
 * Authoritativeness, Trust), SEO on-page, dan GEO (siap dikutip mesin AI).
 *
 * Skor ini adalah checklist kelengkapan, bukan skor resmi Google. Google tidak
 * memberi angka E-E-A-T; skor ini membantu penulis tidak melewatkan sinyal penting.
 */
class SkorEeat
{
    /**
     * @param  array<string, mixed>  $data  Data artikel (dari form atau model).
     * @return array{skor: int, cek: list<array{grup: string, label: string, poin: int, maks: int, saran: string}>}
     */
    public static function hitung(array $data): array
    {
        $isiHtml = (string) ($data['isi'] ?? '');
        $teks = trim(preg_replace('/\s+/', ' ', strip_tags($isiHtml)));
        $jumlahKata = $teks === '' ? 0 : count(preg_split('/\s+/', $teks));
        $paragrafPertama = Str::lower(Str::limit($teks, 300, ''));

        $kataKunci = Str::lower(trim((string) ($data['kata_kunci'] ?? '')));
        $judul = Str::lower((string) ($data['meta_judul'] ?? '') ?: (string) ($data['judul'] ?? ''));
        $metaDeskripsi = (string) ($data['meta_deskripsi'] ?? '');
        $panjangMeta = Str::length($metaDeskripsi);

        $sumber = collect($data['sumber'] ?? [])->filter(fn ($item) => filled($item['url'] ?? null));
        $faq = collect($data['faq'] ?? [])->filter(fn ($item) => filled($item['tanya'] ?? null) && filled($item['jawab'] ?? null));
        $jumlahSubjudul = preg_match_all('/<h[23][\s>]/i', $isiHtml);
        $tautanInternal = preg_match('~href="(/|'.preg_quote(url('/'), '~').')~i', $isiHtml) === 1;

        $cek = [
            ['Pengalaman & Keahlian', 'Nama penulis diisi', filled($data['penulis_nama'] ?? null) ? 10 : 0, 10,
                'Tulis nama asli penulis (pengajar Villa Merah), bukan "Admin".'],
            ['Pengalaman & Keahlian', 'Peran / kredensial penulis', filled($data['penulis_peran'] ?? null) ? 10 : 0, 10,
                'Contoh: "Pengajar Seni Rupa sejak 2015, alumni FSRD ITB".'],
            ['Pengalaman & Keahlian', 'Bio penulis (min. 80 karakter)', Str::length((string) ($data['penulis_bio'] ?? '')) >= 80 ? 5 : 0, 5,
                'Ceritakan pengalaman nyata mengajar/menilai portofolio.'],
            ['Otoritas', 'Ditinjau oleh ahli', filled($data['peninjau_nama'] ?? null) ? 5 : 0, 5,
                'Minta pengajar senior meninjau dan cantumkan namanya.'],
            ['Kepercayaan', 'Sumber referensi (min. 2 tautan)', min(15, $sumber->count() * 8), 15,
                'Tautkan sumber resmi: snpmb.id, admission.itb.ac.id, situs kampus.'],
            ['Kualitas Isi', 'Panjang isi (min. 800 kata)', $jumlahKata >= 800 ? 10 : ($jumlahKata >= 400 ? 5 : 0), 10,
                "Saat ini {$jumlahKata} kata. Bahas tuntas: langkah, contoh, kesalahan umum."],
            ['Kualitas Isi', 'Minimal 2 subjudul (H2/H3)', $jumlahSubjudul >= 2 ? 5 : 0, 5,
                'Pecah isi dengan subjudul agar mudah dipindai pembaca dan mesin AI.'],
            ['Kualitas Isi', 'Tautan ke halaman lain di situs', $tautanInternal ? 5 : 0, 5,
                'Tautkan ke /program, /jalur-masuk, atau artikel terkait.'],
            ['SEO', 'Meta deskripsi 120–160 karakter', $panjangMeta >= 120 && $panjangMeta <= 160 ? 10 : ($panjangMeta >= 70 ? 5 : 0), 10,
                "Saat ini {$panjangMeta} karakter."],
            ['SEO', 'Kata kunci fokus ada di judul', $kataKunci !== '' && Str::contains($judul, $kataKunci) ? 5 : 0, 5,
                'Isi kata kunci fokus, lalu pakai di judul/meta judul.'],
            ['SEO', 'Kata kunci fokus ada di meta deskripsi', $kataKunci !== '' && Str::contains(Str::lower($metaDeskripsi), $kataKunci) ? 5 : 0, 5,
                'Sebut kata kunci secara alami di meta deskripsi.'],
            ['SEO', 'Kata kunci di paragraf pembuka', $kataKunci !== '' && Str::contains($paragrafPertama, $kataKunci) ? 5 : 0, 5,
                'Sebut kata kunci di 2–3 kalimat pertama.'],
            ['GEO (Mesin AI)', 'Ringkasan jawaban singkat (TL;DR)', Str::length((string) ($data['tldr'] ?? '')) >= 80 ? 5 : 0, 5,
                'Jawab inti pertanyaan dalam 2–3 kalimat lugas. Bagian ini sering dikutip ChatGPT/Gemini.'],
            ['GEO (Mesin AI)', 'FAQ (min. 2 pertanyaan)', $faq->count() >= 2 ? 5 : 0, 5,
                'Tambahkan pertanyaan yang sering ditanyakan siswa/orang tua.'],
        ];

        $cek = array_map(fn (array $baris) => array_combine(['grup', 'label', 'poin', 'maks', 'saran'], $baris), $cek);

        return [
            'skor' => (int) array_sum(array_column($cek, 'poin')),
            'cek' => $cek,
        ];
    }

    public static function predikat(int $skor): string
    {
        return match (true) {
            $skor >= 85 => 'Sangat baik',
            $skor >= 70 => 'Baik',
            $skor >= 50 => 'Cukup',
            default => 'Perlu dilengkapi',
        };
    }

    public static function warna(int $skor): string
    {
        return match (true) {
            $skor >= 70 => 'success',
            $skor >= 50 => 'warning',
            default => 'danger',
        };
    }
}
