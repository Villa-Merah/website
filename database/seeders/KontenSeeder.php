<?php

namespace Database\Seeders;

use App\Models\Alumni;
use App\Models\Cabang;
use App\Models\Faq;
use App\Models\Galeri;
use App\Models\JalurMasuk;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\Testimoni;
use App\Models\Video;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Isi awal konten situs dari config/villamerah.php.
 * Aman dijalankan ulang: hanya mengisi tabel yang masih kosong.
 */
class KontenSeeder extends Seeder
{
    public function run(): void
    {
        $konten = config('villamerah');

        $this->pengaturan($konten);

        $this->isiJikaKosong(Cabang::class, collect($konten['cabang'])
            ->map(fn (array $cabang, string $kode) => ['kode' => $kode, ...$cabang])->values());

        $this->isiJikaKosong(Program::class, collect($konten['program']));
        $this->isiJikaKosong(JalurMasuk::class, collect($konten['jalur']));
        $this->isiJikaKosong(Faq::class, collect($konten['faq'])
            ->map(fn (array $item) => [...$item, 'kategori' => 'Seputar Villa Merah', 'tampil_beranda' => true]));

        $this->isiJikaKosong(Testimoni::class, collect($konten['testimoni'])
            ->map(fn (array $item, int $urutan) => [...$item, 'tampil_beranda' => $urutan < 3]));

        $this->isiJikaKosong(Video::class, collect($konten['video_testimoni'])
            ->map(fn (array $item) => [
                'youtube_id' => $item['id'],
                'judul' => $item['judul'],
                'label' => $item['label'],
                'tampil_beranda' => $item['beranda'],
            ]));

        $this->isiJikaKosong(Alumni::class, collect($konten['kelulusan']['alumni']));

        $this->isiJikaKosong(Galeri::class, collect([
            ['kategori' => 'kegiatan', 'nama' => 'kelas-latihan-mandiri', 'judul' => 'Latihan dengan waktu terbatas', 'alt' => 'Siswa berlatih menggambar dengan tenang di ruang kelas yang terang', 'beranda' => true],
            ['kategori' => 'kegiatan', 'nama' => 'kelas-proporsi-wajah', 'judul' => 'Materi proporsi wajah', 'alt' => 'Pengajar menunjukkan contoh gambar proporsi wajah kepada siswa', 'beranda' => false],
            ['kategori' => 'kegiatan', 'nama' => 'kelas-gambar-figur', 'judul' => 'Gambar figur', 'alt' => 'Siswa menggambar figur manusia sementara pengajar mencontohkan di papan', 'beranda' => false],
            ['kategori' => 'kegiatan', 'nama' => 'kelas-papan-figur', 'judul' => 'Anatomi & figur', 'alt' => 'Pengajar menerangkan anatomi figur di papan kepada siswa yang sedang menggambar', 'beranda' => false],
            ['kategori' => 'kegiatan', 'nama' => 'kelas-bimbingan-pengajar', 'judul' => 'Bimbingan langsung pengajar', 'alt' => 'Pengajar membimbing siswa menggambar sketsa di meja studio', 'beranda' => false],
            ['kategori' => 'kegiatan', 'nama' => 'kelas-meja-panjang', 'judul' => 'Latihan bersama di studio', 'alt' => 'Siswa menggambar bersama di meja panjang sementara pengajar memeriksa karya', 'beranda' => false],
            ['kategori' => 'kegiatan', 'nama' => 'kelas-materi-figur-papan', 'judul' => 'Materi proporsi figur', 'alt' => 'Pengajar menerangkan proporsi figur manusia di papan tulis kepada siswa', 'beranda' => false],
            ...collect($konten['karya'])->map(fn (array $item) => ['kategori' => 'karya', ...$item, 'beranda' => $item['portrait']]),
            ...collect($konten['art_camp'])->map(fn (array $item) => ['kategori' => 'art_camp', ...$item]),
        ])->map(fn (array $item) => [
            'kategori' => $item['kategori'],
            'judul' => $item['judul'],
            'alt' => $item['alt'],
            'gambar' => 'images/'.$item['nama'],
            'tampil_beranda' => $item['beranda'],
        ]));
    }

    /**
     * @param  array<string, mixed>  $konten
     */
    private function pengaturan(array $konten): void
    {
        $bawaan = [
            'hero' => [
                'label' => 'Trial class setiap Sabtu & Minggu',
                'judul_awal' => 'Masuk Seni Rupa, Desain & Arsitektur',
                'judul_sorot' => 'impianmu.',
                'judul_akhir' => '',
                'deskripsi' => 'Portofolio untuk SNBP & SNBT, tes gambar untuk jalur mandiri. Mulai dari dasar, bukan bakat semata.',
                'poin' => ['3 cabang + kelas online', 'Kelas kecil 12 siswa (Gold)', 'FSRD, DKV & Arsitektur'],
                'kartu_label' => 'Siap 2 jalur',
                'kartu_isi' => 'Portofolio SNBP/SNBT + tes gambar Mandiri dalam satu persiapan.',
            ],
            'halaman_program' => [
                'judul_awal' => 'Satu tujuan,',
                'judul_sorot' => 'banyak jalan masuk.',
                'deskripsi' => 'Pilih berdasarkan jurusan tujuan, jalur seleksi, dan cara belajar yang paling cocok dengan jadwalmu. Semua program mencakup review karya personal oleh pengajar.',
                'konsultasi_judul' => 'Belum yakin? Konsultasi gratis 15 menit.',
                'konsultasi_isi' => 'Kami bantu petakan jalur seleksi & program.',
                'panduan' => [
                    ['kondisi' => 'Kelas XII', 'isi' => 'Nilai rapor bagus & sekolah eligible → Intensif SNBP. Ingin jaga-jaga → Intensif SNBP + SNBT.'],
                    ['kondisi' => 'Kelas X–XI', 'isi' => 'Mulai membangun dasar dan portofolio sejak dini → Minat Seni atau Hybrid.'],
                    ['kondisi' => 'Luar kota', 'isi' => 'Tidak di Bandung/Jakarta → Kelas Online (live bersama pengajar).'],
                    ['kondisi' => 'Gap year', 'isi' => 'Sudah lulus dan ingin coba lagi → Intensif SNBT + Seleksi Mandiri.'],
                ],
            ],
            'pilihan' => [
                'label' => 'Mulai dari sini',
                'judul' => 'Kamu yang mana?',
                'deskripsi' => 'Setiap kelas dan tujuan butuh persiapan yang berbeda. Pilih yang paling dekat dengan kondisimu.',
                'item' => [
                    ['label' => 'Kelas XII & alumni', 'judul' => 'Seni Rupa & Desain', 'isi' => 'Siapkan portofolio SNBP/SNBT dan tes gambar jalur mandiri untuk FSRD, DKV, Interior, Produk, dan Kriya.', 'program' => 'srd-xii'],
                    ['label' => 'Kelas XII & alumni', 'judul' => 'Arsitektur', 'isi' => 'Latihan gambar perspektif dan ruang untuk SAPPK ITB, USM UNPAR, dan kampus arsitektur lainnya.', 'program' => 'arsitektur'],
                    ['label' => 'Kelas X – XI', 'judul' => 'Mulai Lebih Awal', 'isi' => 'Belum punya dasar? Program Minat Seni melatih dari nol, sambil mengenali jurusan yang paling cocok.', 'program' => 'minat-seni'],
                ],
            ],
            'alasan' => [
                'label' => 'Kenapa Villa Merah',
                'judul_awal' => 'Belajar menggambar di rumah para',
                'judul_sorot' => 'guru besar',
                'judul_akhir' => 'ITB.',
                'item' => [
                    ['judul' => 'Persiapan sesuai jalur', 'isi' => 'Program dibagi per jalur: SNBP, SNBT, dan Seleksi Mandiri. Latihanmu tepat sasaran.'],
                    ['judul' => 'Kelas kecil', 'isi' => 'Program Gold dibatasi 12 siswa per kelas, jadi setiap karya mendapat masukan.'],
                    ['judul' => 'Dari dasar sampai portofolio', 'isi' => 'Gambar dasar, gambar narasi (gambar suasana), gambar komposisi, sampai karya bebas untuk portofolio.'],
                    ['judul' => 'Tatap muka, hybrid & online', 'isi' => 'Bandung, Jakarta Selatan, Jakarta Pusat, atau live Google Meet dari mana saja.'],
                ],
            ],
            'sejarah' => [
                'label' => 'Gedung 1922',
                'judul' => 'Gedung bersejarah karya R.L.A. Schoemaker.',
                'isi' => 'Villa Merah dibangun tahun 1922 sebagai rumah dinas guru besar ITB, lalu menjadi asrama mahasiswa. Penghuninya antara lain Prof. Muhtar Apin (Seni Rupa ITB) dan Prof. Hasan Purbo (Arsitektur ITB). Kini gedung ini menjadi tempat belajar calon mahasiswa seni, desain, dan arsitektur.',
                'gambar' => 'images/gedung-villa-merah',
                'alt' => 'Gedung Villa Merah di Jl. Anggrek 49 Bandung, rumah bergaya kolonial dengan atap genteng bertingkat, karya R.L.A. Schoemaker tahun 1922',
            ],
            'cookie' => [
                'aktif' => true,
                'versi' => '1',
                'judul' => 'Kami menggunakan cookie',
                'teks' => 'Cookie membantu kami memahami cara situs dipakai (analitik) dan mengukur iklan di Instagram, Facebook, dan TikTok (pemasaran). Kamu bebas memilih; situs tetap bisa dipakai tanpa cookie tambahan.',
            ],
            'privasi' => [
                'diperbarui' => now()->toDateString(),
                'isi' => $this->templatPrivasi($konten),
            ],
            ...$konten['teks_beranda'],
            'jam_layanan' => $konten['jam_layanan'],
            'cabang_online' => $konten['cabang_online'],
            'sosial' => collect($konten['sosial'])->map(fn (string $url, string $nama) => ['nama' => $nama, 'url' => $url])->values()->all(),
            'kelulusan' => [
                'periode' => $konten['kelulusan']['periode'],
                'statistik' => $konten['kelulusan']['statistik'],
                'kampus' => $konten['kelulusan']['kampus'],
            ],
        ];

        // Kunci baru diisi; kunci lama hanya dilengkapi bagian yang belum ada,
        // jadi teks yang sudah diedit di admin tidak tertimpa.
        foreach ($bawaan as $kunci => $nilai) {
            $sekarang = Pengaturan::query()->where('kunci', $kunci)->value('nilai');
            $sekarang = is_string($sekarang) ? json_decode($sekarang, true) : $sekarang;

            if ($sekarang === null) {
                Pengaturan::simpan($kunci, $nilai);
            } elseif (is_array($sekarang) && is_array($nilai) && array_diff_key($nilai, $sekarang) !== []) {
                Pengaturan::simpan($kunci, [...$nilai, ...$sekarang]);
            }
        }
    }

    /**
     * Templat awal Kebijakan Privasi. [TODO] Wajib ditinjau pemilik/penasihat hukum sebelum situs online.
     *
     * @param  array<string, mixed>  $konten
     */
    private function templatPrivasi(array $konten): string
    {
        $wa = $konten['cabang']['bandung']['wa_label'] ?? '';

        return <<<HTML
<p><strong>[TODO: tinjau dan sesuaikan kebijakan ini dengan penasihat hukum sebelum situs online.]</strong></p>
<p>Bimbel Gambar Villa Merah ("kami") menghormati privasi kamu. Kebijakan ini menjelaskan data apa yang kami kumpulkan melalui situs ini, untuk apa, dan hak kamu sesuai Undang-Undang No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP).</p>
<h2>Data yang kami kumpulkan</h2>
<ul>
<li><strong>Form pendaftaran trial class:</strong> nama, nomor WhatsApp, peran (siswa/orang tua), kelas, minat jurusan, cabang, dan catatan yang kamu tulis.</li>
<li><strong>Statistik kunjungan:</strong> halaman yang dibuka, tanggal, dan situs asal kunjungan. Kami tidak menyimpan alamat IP; pengunjung dikenali dengan kode acak yang berganti setiap hari.</li>
<li><strong>Cookie:</strong> hanya jika kamu menyetujuinya (lihat bagian Cookie).</li>
</ul>
<h2>Untuk apa data dipakai</h2>
<ul>
<li>Menghubungi kamu lewat WhatsApp untuk jadwal trial class dan informasi program.</li>
<li>Memahami halaman mana yang berguna agar situs terus diperbaiki.</li>
<li>Jika kamu menyetujui cookie pemasaran: mengukur efektivitas iklan kami di Meta (Facebook/Instagram) dan TikTok.</li>
</ul>
<p>Kami tidak menjual data pribadi kamu.</p>
<h2>Cookie</h2>
<ul>
<li><strong>Wajib:</strong> menjaga sesi dan keamanan form. Selalu aktif.</li>
<li><strong>Analitik (opsional):</strong> Google Analytics / Google Tag Manager.</li>
<li><strong>Pemasaran (opsional):</strong> Meta Pixel dan TikTok Pixel. Jika disetujui, saat kamu mengirim form pendaftaran kami juga mengirim nomor WhatsApp dan nama depan dalam bentuk terenkripsi satu arah (hash) ke Meta untuk mengukur hasil iklan.</li>
</ul>
<p>Kamu bisa mengubah pilihan kapan saja lewat tautan "Pengaturan cookie" di bagian bawah setiap halaman.</p>
<h2>Penyimpanan &amp; keamanan</h2>
<p>Data pendaftaran disimpan di server kami dan hanya bisa diakses admin Villa Merah. [TODO: tentukan lama penyimpanan, mis. 2 tahun setelah pendaftaran terakhir.]</p>
<h2>Hak kamu</h2>
<p>Kamu berhak meminta salinan, perbaikan, atau penghapusan data pribadi kamu, serta menarik persetujuan. Untuk anak di bawah 18 tahun, permintaan dapat diajukan oleh orang tua/wali.</p>
<h2>Hubungi kami</h2>
<p>Ajukan pertanyaan atau permintaan terkait data pribadi melalui WhatsApp admin {$wa} atau datang ke cabang terdekat. [TODO: tambahkan email resmi.]</p>
HTML;
    }

    /**
     * @param  class-string<Model>  $model
     * @param  Collection<int, array<string, mixed>>  $baris
     */
    private function isiJikaKosong(string $model, $baris): void
    {
        if ($model::query()->exists()) {
            return;
        }

        $baris->values()->each(fn (array $data, int $urutan) => $model::query()->create([...$data, 'urutan' => $urutan + 1]));
    }
}
