<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\Artikel;
use App\Models\Cabang;
use App\Models\Faq;
use App\Models\Galeri;
use App\Models\JalurMasuk;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\Testimoni;
use App\Models\Video;
use Illuminate\View\View;

class HalamanController extends Controller
{
    public function beranda(): View
    {
        $galeriBeranda = Galeri::query()->aktif()->where('tampil_beranda', true)->terurut()->get()->groupBy('kategori');

        return view('pages.beranda', [
            'hero' => Pengaturan::ambil('hero', []),
            'waUtama' => Cabang::query()->terurut()->value('wa'),
            'pilihan' => Pengaturan::ambil('pilihan', []),
            'alasan' => Pengaturan::ambil('alasan', []),
            'sejarah' => Pengaturan::ambil('sejarah', []),
            'kelulusan' => Pengaturan::ambil('kelulusan', []),
            'alumni' => Alumni::query()->aktif()->terurut()->get(),
            'faq' => Faq::query()->aktif()->where('tampil_beranda', true)->terurut()->get(),
            'testimoni' => Testimoni::query()->aktif()->where('tampil_beranda', true)->terurut()->get(),
            'video' => Video::query()->aktif()->where('tampil_beranda', true)->terurut()->get(),
            'galeriKegiatan' => $galeriBeranda->get('kegiatan', collect())->take(8)->values(),
            'karya' => $galeriBeranda->get('karya', collect())->take(4),
            'artCamp' => $galeriBeranda->get('art_camp', collect())->take(3),
            'artikel' => Artikel::query()->terbit()->latest('terbit_pada')->take(3)->get(),
        ]);
    }

    public function faq(): View
    {
        return view('pages.faq', [
            'faq' => Faq::query()->aktif()->terurut()->get()->groupBy(fn (Faq $faq): string => $faq->kategori ?: 'Umum'),
        ]);
    }

    public function program(): View
    {
        return view('pages.program', ['program' => Program::query()->aktif()->terurut()->get()]);
    }

    public function jalurMasuk(): View
    {
        return view('pages.jalur-masuk', ['jalur' => JalurMasuk::query()->terurut()->get()]);
    }

    public function galeri(): View
    {
        return view('pages.galeri', [
            'galeri' => Galeri::query()->aktif()->whereNotNull('gambar')->terurut()->get()->groupBy('kategori'),
        ]);
    }

    public function testimoni(): View
    {
        return view('pages.testimoni', [
            'video' => Video::query()->aktif()->terurut()->get(),
            'testimoni' => Testimoni::query()->aktif()->terurut()->get(),
        ]);
    }

    public function kontak(): View
    {
        return view('pages.kontak', ['cabang' => Cabang::query()->terurut()->get()]);
    }
}
