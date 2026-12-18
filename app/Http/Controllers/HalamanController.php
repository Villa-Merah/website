<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\Artikel;
use App\Models\Cabang;
use App\Models\Faq;
use App\Models\Galeri;
use App\Models\Halaman;
use App\Models\JalurMasuk;
use App\Models\KategoriGaleri;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\Testimoni;
use App\Models\Video;
use App\Support\InfografisKelulusan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HalamanController extends Controller
{
    public function beranda(): View
    {
        $galeriBeranda = Galeri::query()->aktif()->where('tampil_beranda', true)->terurut()->get()->groupBy('kategori');

        return view('pages.beranda', [
            'hero' => Pengaturan::ambil('hero', []),
            'pilihan' => Pengaturan::ambil('pilihan', []),
            'alasan' => Pengaturan::ambil('alasan', []),
            'sejarah' => Pengaturan::ambil('sejarah', []),
            'kelulusan' => Pengaturan::ambil('kelulusan', []),
            'teksTestimoni' => Pengaturan::ambil('testimoni_beranda') ?? config('villamerah.teks_beranda.testimoni_beranda'),
            'teksKarya' => Pengaturan::ambil('karya_beranda') ?? config('villamerah.teks_beranda.karya_beranda'),
            'teksPanduan' => Pengaturan::ambil('panduan_beranda') ?? config('villamerah.teks_beranda.panduan_beranda'),
            // Beranda cukup 5 contoh; daftar lengkap di /kelulusan.
            'alumni' => Alumni::query()->aktif()->where('tampil_beranda', true)->terurut()->take(5)->get(),
            'jumlahPenerimaan' => Alumni::query()->aktif()->count(),
            'infografis' => InfografisKelulusan::dari(Alumni::query()->aktif()->get(['kampus', 'kelompok'])),
            'faq' => Faq::query()->aktif()->where('tampil_beranda', true)->terurut()->get(),
            'testimoni' => Testimoni::query()->aktif()->where('tampil_beranda', true)->terurut()->get(),
            'video' => Video::query()->aktif()->where('tampil_beranda', true)->terurut()->get(),
            'galeriKegiatan' => $galeriBeranda->get('kegiatan', collect())->take(8)->values(),
            'karya' => $galeriBeranda->get('karya', collect())->take(4),
            // Bagian Art Camp juga memuat foto Art Camp Arsitektur (kategori "arsitektur").
            'artCamp' => $galeriBeranda->flatten(1)->whereIn('kategori', ['art_camp', 'arsitektur'])->sortBy([['urutan', 'asc'], ['id', 'asc']])->take(3)->values(),
            'artikel' => Artikel::query()->terbit()->latest('terbit_pada')->take(3)->get(),
        ]);
    }

    /**
     * Daftar lengkap penerimaan alumni, bisa difilter per kelompok dan dicari nama/sekolah/kampus.
     */
    public function kelulusan(Request $request): View
    {
        $kelompok = in_array($request->query('kelompok'), Alumni::KELOMPOK, true) ? $request->query('kelompok') : null;
        $cari = trim((string) $request->query('cari'));
        $semua = Alumni::query()->aktif()->terurut()->get();

        $hasil = $semua
            ->when($kelompok, fn ($daftar) => $daftar->where('kelompok', $kelompok))
            ->when($cari !== '', fn ($daftar) => $daftar->filter(fn (Alumni $alumni): bool => str($alumni->nama.' '.$alumni->sekolah.' '.$alumni->kampus.' '.$alumni->jurusan)->lower()->contains(str($cari)->lower())))
            ->groupBy(fn (Alumni $alumni): string => $alumni->kelompok ?: 'Lainnya')
            ->sortBy(fn ($daftar, string $nama): int => ($urutan = array_search($nama, Alumni::KELOMPOK, true)) === false ? 99 : $urutan);

        return view('pages.kelulusan', [
            'kelulusan' => Pengaturan::ambil('kelulusan', []),
            'hasil' => $hasil,
            'jumlahPerKelompok' => $semua->countBy(fn (Alumni $alumni): string => $alumni->kelompok ?: 'Lainnya'),
            'jumlahSemua' => $semua->count(),
            'kelompok' => $kelompok,
            'cari' => $cari,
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
        return view('pages.program', [
            'program' => Program::query()->utama()->aktif()->terurut()
                ->with(['turunan' => fn ($query) => $query->aktif()])->get(),
            'halaman' => Pengaturan::ambil('halaman_program', []),
            'waUtama' => Cabang::query()->terurut()->value('wa'),
        ]);
    }

    public function programDetail(Program $program): View
    {
        $program->load(['induk', 'turunan' => fn ($query) => $query->aktif()]);
        abort_unless($program->tampilDiSitus(), 404);
        // Kartu paket membaca spesifikasi warisan program utama tanpa query tambahan.
        $program->turunan->each->setRelation('induk', $program);

        // Turunan: tampilkan saudara satu program utama; program utama: program utama lain (kategori sama dulu).
        $terkait = $program->adalahTurunan()
            ? Program::query()->aktif()->where('parent_id', $program->parent_id)->whereKeyNot($program->getKey())->terurut()->take(3)->get()
            : Program::query()->utama()->aktif()->whereKeyNot($program->getKey())->terurut()->get()
                ->sortByDesc(fn (Program $item): bool => $item->kategori === $program->kategori)
                ->take(3);

        return view('pages.program-detail', [
            'program' => $program,
            'terkait' => $terkait,
            'karya' => Galeri::query()->aktif()->where('kategori', 'karya')->terurut()->take(4)->get(),
            'waUtama' => Cabang::query()->terurut()->value('wa'),
        ]);
    }

    public function jalurMasuk(): View
    {
        return view('pages.jalur-masuk', ['jalur' => JalurMasuk::query()->terurut()->get()]);
    }

    public function galeri(): View
    {
        return view('pages.galeri', [
            'kategori' => KategoriGaleri::query()->aktif()->terurut()
                ->with(['foto' => fn ($query) => $query->aktif()->whereNotNull('gambar')->terurut()])
                ->get()
                ->filter(fn (KategoriGaleri $kategori): bool => $kategori->foto->isNotEmpty()),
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

    /**
     * Halaman bebas buatan admin. Draf hanya bisa dipratinjau admin yang berhak.
     */
    public function halaman(Halaman $halaman): View
    {
        abort_unless($halaman->aktif || (auth()->user()?->can('view', $halaman) ?? false), 404);

        return view('pages.halaman', ['halaman' => $halaman]);
    }
}
