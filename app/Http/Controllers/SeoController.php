<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use App\Models\Cabang;
use App\Models\Halaman;
use App\Models\Pengaturan;
use App\Models\Program;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        return response()
            ->view('sitemap', [
                'halaman' => ['beranda', 'program', 'jalur-masuk', 'galeri', 'testimoni', 'kontak', 'faq', 'kelulusan', 'artikel.index', 'privasi'],
                'halamanBebas' => Halaman::query()->where('aktif', true)->where('noindex', false)->terurut()->get(['slug', 'updated_at']),
                'artikel' => Artikel::query()->terbit()->where('noindex', false)->latest('terbit_pada')->get(['slug', 'updated_at']),
                'program' => Program::query()->aktif()
                    ->where(fn ($query) => $query->whereNull('parent_id')->orWhereHas('induk', fn ($induk) => $induk->where('aktif', true)))
                    ->terurut()->get(['kode', 'updated_at']),
            ])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $isi = implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /livewire',
            '',
            'Sitemap: '.route('sitemap'),
            '',
        ]);

        return response($isi)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * llms.txt: ringkasan situs dalam Markdown untuk mesin AI (ChatGPT, Perplexity, Gemini).
     * Membantu GEO karena memberi konteks resmi yang mudah dikutip.
     */
    public function llms(): Response
    {
        $baris = [
            '# Bimbel Gambar Villa Merah',
            '',
            '> '.Pengaturan::ambil('seo.deskripsi', 'Bimbel gambar persiapan masuk PTN jurusan Seni Rupa, Desain, dan Arsitektur.'),
            '',
            '## Halaman utama',
            '- ['.'Program bimbel'.']('.route('program').'): '.Program::query()->aktif()->terurut()->pluck('judul')->implode(', '),
            '- [Jalur masuk PTN]('.route('jalur-masuk').'): portofolio SNBP/SNBT dan tes gambar jalur mandiri',
            '- [Galeri karya siswa]('.route('galeri').')',
            '- [Testimoni alumni]('.route('testimoni').')',
            '- [FAQ jalur masuk PTN & portofolio]('.route('faq').')',
            '- [Data kelulusan alumni]('.route('kelulusan').'): daftar alumni yang diterima PTN, IUP, kampus swasta, dan luar negeri',
            '- [Kontak & trial class]('.route('kontak').'): trial class setiap Sabtu dan Minggu',
            '',
            '## Cabang',
            ...Cabang::query()->terurut()->get()->map(fn (Cabang $cabang) => "- {$cabang->nama}: {$cabang->alamat}. WhatsApp {$cabang->wa_label}"),
            '',
            '## Artikel',
            ...Artikel::query()->terbit()->where('noindex', false)->latest('terbit_pada')->take(50)->get()
                ->map(fn (Artikel $artikel) => '- ['.$artikel->judul.']('.route('artikel.show', $artikel).'): '.$artikel->deskripsiSeo()),
            '',
        ];

        return response(implode("\n", $baris))->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
