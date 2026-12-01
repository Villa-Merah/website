<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

/**
 * FAQ halaman /faq dari dokumen "FAQ WEBSITE TERBARU" (Des 2026):
 * jalur masuk PTN dan portofolio seni & desain. Aman dijalankan ulang (berdasarkan pertanyaan).
 */
class FaqJalurMasukSeeder extends Seeder
{
    public function run(): void
    {
        $urutan = (int) Faq::query()->max('urutan');

        foreach ($this->daftar() as $kategori => $pertanyaan) {
            foreach ($pertanyaan as $tanya => $jawab) {
                Faq::query()->updateOrCreate(
                    ['tanya' => $tanya],
                    ['jawab' => $jawab, 'kategori' => $kategori, 'aktif' => true, 'tampil_beranda' => false, 'urutan' => ++$urutan],
                );
            }
        }
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function daftar(): array
    {
        return [
            'Jalur Masuk PTN' => [
                'Apa itu SNBP?' => 'SNBP (Seleksi Nasional Berdasarkan Prestasi) adalah jalur masuk Perguruan Tinggi Negeri (PTN) yang menggunakan prestasi akademik dan non-akademik siswa selama di SMA/SMK/MA tanpa tes tertulis. Penilaian utamanya berasal dari nilai rapor dan prestasi pendukung.',
                'Apa itu SNBT?' => 'SNBT (Seleksi Nasional Berdasarkan Tes) adalah jalur masuk PTN melalui hasil UTBK (Ujian Tulis Berbasis Komputer). Semua peserta bersaing berdasarkan nilai tes yang diperoleh.',
                'Apa itu Seleksi Mandiri?' => 'Seleksi Mandiri adalah jalur penerimaan mahasiswa baru yang diselenggarakan langsung oleh masing-masing PTN. Mekanisme seleksinya berbeda-beda, bisa menggunakan tes, nilai UTBK, nilai rapor, portofolio, atau kombinasi semuanya.',
                'Apa perbedaan SNBP, SNBT, dan Seleksi Mandiri?' => "- SNBP: berdasarkan prestasi, tanpa tes, hanya untuk siswa eligible.\n- SNBT: berdasarkan tes UTBK, terbuka untuk lulusan sesuai ketentuan.\n- Seleksi Mandiri: aturan ditentukan masing-masing kampus, bisa dengan tes atau tanpa tes, sesuai syarat kampus.",
                'Siapa yang bisa ikut SNBP?' => 'Hanya siswa kelas XII yang dinyatakan eligible oleh sekolah sesuai kuota yang ditentukan.',
                'Siapa yang bisa ikut SNBT?' => 'Lulusan SMA/SMK/MA sederajat sesuai ketentuan tahun yang berlaku, baik lulusan tahun berjalan maupun beberapa tahun sebelumnya sesuai aturan resmi.',
                'Apakah semua siswa boleh mendaftar Seleksi Mandiri?' => 'Sebagian besar boleh, selama memenuhi syarat yang ditetapkan oleh universitas yang dituju.',
                'Apa syarat utama untuk masing-masing jalur?' => "SNBP:\n- Siswa eligible\n- Memiliki akun SNPMB\n- Nilai rapor lengkap\n\nSNBT:\n- Memiliki akun SNPMB\n- Mengikuti UTBK\n\nSeleksi Mandiri:\n- Mengikuti syarat masing-masing kampus\n- Bisa menggunakan nilai UTBK, rapor, tes mandiri, atau portofolio",
                'Dokumen apa saja yang harus disiapkan?' => "Umumnya meliputi:\n- Kartu identitas\n- Pas foto\n- Nilai rapor\n- Akun SNPMB\n- Portofolio (untuk jurusan seni/desain)\n- Sertifikat prestasi (jika diperlukan)",
                'Apa yang dinilai dalam SNBP?' => "- Nilai rapor\n- Konsistensi prestasi akademik\n- Prestasi tambahan\n- Portofolio (untuk jurusan tertentu)",
                'Apa yang dinilai dalam SNBT?' => 'Nilai UTBK yang mencakup kemampuan berpikir, penalaran, dan literasi sesuai ketentuan yang berlaku.',
                'Apa yang dinilai dalam Seleksi Mandiri?' => "Tergantung kampus, misalnya:\n- Nilai UTBK\n- Tes mandiri\n- Nilai rapor\n- Portofolio\n- Wawancara",
                'Apakah nilai rapor berpengaruh besar di SNBP?' => 'Ya. Nilai rapor merupakan komponen utama dalam seleksi SNBP.',
                'Apakah hasil tes sangat menentukan di SNBT?' => 'Ya. Nilai UTBK menjadi faktor utama penentu kelulusan.',
                'Kapan pendaftaran SNBP dibuka?' => 'Biasanya berlangsung pada awal tahun (sekitar Januari–Februari), mengikuti jadwal resmi SNPMB setiap tahun.',
                'Kapan UTBK SNBT dilaksanakan?' => 'Umumnya sekitar April–Mei setiap tahun, sesuai jadwal resmi.',
                'Kapan Seleksi Mandiri biasanya dibuka?' => 'Biasanya setelah hasil SNBT diumumkan, sekitar Mei hingga Juli, tergantung masing-masing PTN.',
                'Apakah jadwal tiap kampus sama untuk jalur mandiri?' => 'Tidak. Setiap universitas memiliki jadwal sendiri.',
                'Bagaimana alur pendaftaran masing-masing jalur?' => "SNBP:\n- Sekolah mengisi PDSS\n- Siswa membuat akun SNPMB\n- Memilih jurusan\n- Finalisasi\n- Menunggu hasil\n\nSNBT:\n- Membuat akun SNPMB\n- Mendaftar UTBK\n- Membayar biaya (jika berlaku)\n- Mengikuti UTBK\n- Memilih jurusan\n- Menunggu hasil\n\nSeleksi Mandiri: mengikuti alur yang ditentukan oleh universitas masing-masing.",
                'Jalur mana yang peluang lolosnya paling besar?' => "Tidak ada jalur yang pasti lebih mudah. Peluang bergantung pada:\n- Nilai akademik\n- Skor UTBK\n- Daya saing program studi\n- Strategi memilih jurusan",
                'Bagaimana cara memperbesar peluang lolos SNBP?' => "- Menjaga nilai rapor tetap konsisten\n- Aktif mengikuti kegiatan berprestasi\n- Memilih jurusan yang sesuai kemampuan\n- Memiliki portofolio yang baik (untuk jurusan tertentu)",
                'Bagaimana cara memperbesar peluang lolos SNBT?' => "- Rutin latihan soal\n- Mengikuti simulasi UTBK\n- Memahami pola soal\n- Evaluasi hasil latihan secara berkala",
                'Apa strategi terbaik untuk Seleksi Mandiri?' => "- Pelajari aturan tiap kampus\n- Siapkan dana pendaftaran\n- Manfaatkan nilai UTBK jika bisa digunakan\n- Persiapkan tes tambahan atau portofolio",
                'Apakah bisa ikut lebih dari satu jalur?' => 'Bisa. Banyak peserta mengikuti SNBP, SNBT, dan Seleksi Mandiri secara berurutan sesuai aturan masing-masing jalur.',
                'Apakah SNBP dipungut biaya?' => 'Tidak. Pendaftaran SNBP tidak dipungut biaya bagi peserta.',
                'Berapa biaya pendaftaran SNBT?' => 'Peserta umumnya dikenakan biaya pendaftaran sesuai ketentuan resmi yang berlaku pada tahun pelaksanaan.',
                'Apakah Seleksi Mandiri biasanya lebih mahal?' => 'Ya. Biaya pendaftaran Seleksi Mandiri umumnya ditetapkan masing-masing PTN dan sering kali lebih tinggi dibanding jalur nasional.',
                'Bagaimana kuota penerimaan tiap jalur?' => 'Setiap PTN menetapkan kuota sesuai kebijakan pemerintah dan ketentuan internal kampus. Besarannya dapat berbeda untuk tiap program studi.',
                'Apakah biaya kuliah bisa berbeda tergantung jalur masuk?' => 'Pada banyak PTN, biaya kuliah mengikuti sistem yang berlaku di kampus dan tidak ditentukan oleh jalur masuk. Namun, beberapa kampus memiliki ketentuan tambahan pada jalur tertentu, sehingga calon mahasiswa perlu membaca informasi resmi masing-masing PTN.',
                'Apa yang harus dilakukan setelah lolos SNBP?' => "- Mengikuti verifikasi berkas\n- Melakukan daftar ulang\n- Membayar biaya pendidikan sesuai ketentuan\n- Mengikuti informasi orientasi mahasiswa baru",
                'Apa yang harus dilakukan setelah lolos SNBT?' => 'Segera melakukan daftar ulang sesuai jadwal, melengkapi dokumen, dan memenuhi seluruh persyaratan administrasi kampus.',
                'Apa yang harus dilakukan setelah lolos Seleksi Mandiri?' => 'Mengikuti proses registrasi, verifikasi dokumen, pembayaran, dan tahapan lain sesuai ketentuan universitas.',
                'Apakah bisa ikut Seleksi Mandiri setelah SNBT?' => 'Bisa. Banyak peserta menjadikan Seleksi Mandiri sebagai alternatif apabila belum lolos melalui SNBT atau masih ingin mencoba peluang di PTN tertentu.',
                'Apa konsekuensi jika tidak daftar ulang?' => 'Status kelulusan dapat dibatalkan sehingga kursi yang diperoleh dianggap gugur.',
                'Sebaiknya fokus ke jalur yang mana dulu?' => "Idealnya mempersiapkan ketiganya:\n- Optimalkan peluang di SNBP melalui prestasi dan nilai rapor\n- Persiapkan UTBK untuk SNBT sejak dini\n- Jadikan Seleksi Mandiri sebagai opsi tambahan bila diperlukan",
                'Kapan waktu terbaik mulai persiapan?' => 'Sejak kelas X atau XI. Persiapan lebih awal memberi waktu untuk meningkatkan nilai rapor, membangun prestasi, serta berlatih UTBK secara bertahap.',
                'Bagaimana membagi strategi belajar untuk SNBP dan SNBT?' => "- Prioritaskan nilai rapor dan tugas sekolah agar peluang SNBP tetap tinggi\n- Sisihkan waktu rutin untuk latihan soal UTBK\n- Lakukan evaluasi berkala melalui tryout agar perkembangan belajar dapat dipantau",
                'Bagaimana memilih jurusan yang realistis?' => "Pertimbangkan beberapa hal berikut:\n- Minat dan bakat\n- Kemampuan akademik\n- Nilai UTBK atau rapor\n- Daya saing program studi\n- Prospek karier\n- Peluang diterima berdasarkan data tahun-tahun sebelumnya",
                'Apa kesalahan paling sering saat mendaftar PTN?' => "Beberapa kesalahan yang sering terjadi:\n- Tidak memahami syarat dan jadwal pendaftaran\n- Terlambat membuat akun atau finalisasi data\n- Salah mengunggah dokumen\n- Memilih program studi tanpa mempertimbangkan peluang dan kemampuan\n- Tidak menyiapkan portofolio dengan baik (untuk jurusan yang mewajibkannya)\n- Tidak melakukan daftar ulang setelah dinyatakan lolos",
            ],
            'Portofolio Seni & Desain' => [
                'Apa itu portofolio seni dan desain?' => 'Portofolio seni dan desain dalam SNBP dan SNBT adalah dokumentasi kumpulan karya visual atau penampilan yang wajib dilampirkan oleh peserta yang memilih program studi di bidang seni, desain, dan kriya.',
                'Jurusan apa saja yang membutuhkan portofolio?' => "Ada 11 kelompok portofolio untuk bidang seni dan olahraga:\n- Seni Rupa, Desain, dan Kriya: Seni Rupa, Seni Murni, Pendidikan Seni Rupa, Kriya, Kriya Seni, Pendidikan Kriya, Desain Interior, Desain Komunikasi Visual, Desain Produk/Desain Produk Industri\n- Tari: Tari, Pendidikan Tari\n- Musik: Musik, Pendidikan Musik\n- Seni Karawitan: Seni Karawitan, Pendidikan Seni Karawitan\n- Etnomusikologi\n- Teater: Teater, Seni Pedalangan\n- Fotografi\n- Film dan Televisi\n- Seni Pedalangan\n- Olahraga: Ilmu Keolahragaan, Pendidikan Jasmani, Pendidikan Jasmani Sekolah Dasar, Kepelatihan Fisik Olahraga, D4 Kepelatihan Olahraga, Pendidikan Kepelatihan Olahraga\n- Sendratasik: Sendratasik, Pendidikan Sendratasik, Seni Pertunjukan",
                'Apakah semua jurusan seni wajib mengumpulkan portofolio?' => 'Tidak selalu. Ketentuan dapat berubah setiap tahun. Selalu cek persyaratan program studi pada pengumuman resmi SNPMB dan PTN tujuan.',
                'Apakah portofolio digunakan di SNBP?' => 'Ya. Untuk program studi yang mensyaratkan portofolio, dokumen tersebut menjadi bagian penting dari penilaian selain nilai rapor dan prestasi.',
                'Apakah SNBT juga menggunakan portofolio?' => 'Ya, untuk program studi tertentu yang mewajibkannya. Selain hasil UTBK, peserta juga harus mengunggah portofolio sesuai ketentuan yang berlaku.',
                'Apa tujuan penilaian portofolio?' => "Portofolio digunakan untuk melihat:\n- Kemampuan menggambar atau berkarya\n- Kreativitas\n- Ide dan konsep\n- Kemampuan visual\n- Potensi berkembang selama kuliah",
                'Apa saja yang biasanya dinilai dalam portofolio?' => "Penilai umumnya memperhatikan:\n- Komposisi\n- Proporsi\n- Perspektif\n- Penguasaan teknik\n- Kreativitas\n- Orisinalitas ide\n- Penyampaian konsep\n- Kerapian penyajian",
                'Apakah karya digital diperbolehkan?' => 'Tergantung ketentuan portofolio tahun berjalan dan program studi yang dipilih. Beberapa jurusan menerima karya digital, sementara yang lain meminta karya manual atau kombinasi keduanya.',
                'Apakah boleh menggunakan karya lama?' => 'Boleh, selama karya tersebut merupakan hasil buatan sendiri dan masih sesuai dengan ketentuan portofolio yang berlaku.',
                'Apakah portofolio harus dibuat sendiri?' => 'Ya. Semua karya harus asli hasil pekerjaan peserta. Plagiarisme atau penggunaan karya orang lain dapat menyebabkan peserta didiskualifikasi.',
                'Berapa jumlah karya yang biasanya diminta?' => 'Jumlah karya mengikuti pedoman resmi setiap tahun. Pastikan membaca panduan portofolio sebelum mengunggah.',
                'Apakah portofolio harus berwarna?' => 'Mengikuti instruksi dalam panduan resmi. Ada tugas yang meminta gambar hitam putih, ada pula yang mengharuskan pewarnaan.',
                'Apakah boleh memakai aplikasi desain?' => 'Jika ketentuan memperbolehkan karya digital, boleh menggunakan aplikasi desain sesuai aturan yang berlaku.',
                'Bagaimana jika kemampuan menggambar masih biasa saja?' => 'Kemampuan menggambar dapat ditingkatkan melalui latihan rutin. Penilai juga mempertimbangkan perkembangan, kreativitas, dan cara menyampaikan ide, bukan hanya hasil akhir.',
                'Kapan sebaiknya mulai membuat portofolio?' => 'Idealnya mulai dipersiapkan sejak kelas XI atau bahkan lebih awal, agar punya cukup waktu untuk berlatih dan menghasilkan karya terbaik.',
                'Apa kesalahan yang paling sering terjadi saat membuat portofolio?' => "Beberapa kesalahan yang sering ditemukan:\n- Menyalin karya orang lain\n- Komposisi kurang baik\n- Perspektif kurang tepat\n- Pewarnaan tidak rapi\n- Tidak mengikuti instruksi\n- Mengunggah file dengan kualitas rendah",
                'Bagaimana cara membuat portofolio yang menarik?' => "- Tampilkan karya terbaik\n- Ikuti instruksi dengan teliti\n- Perhatikan komposisi\n- Gunakan teknik yang dikuasai\n- Jaga kebersihan dan kerapian karya\n- Latihan secara konsisten",
                'Apakah portofolio menentukan kelulusan?' => 'Untuk program studi yang mensyaratkannya, portofolio merupakan salah satu komponen penting yang dapat memengaruhi hasil seleksi.',
                'Apakah nilai UTBK tetap penting jika ada portofolio?' => 'Ya. Pada jalur SNBT, hasil UTBK tetap menjadi komponen penting sesuai mekanisme seleksi yang ditetapkan program studi dan perguruan tinggi.',
                'Apakah nilai rapor masih berpengaruh jika ada portofolio?' => 'Pada jalur SNBP, nilai rapor tetap menjadi komponen utama seleksi, sedangkan portofolio menjadi pelengkap atau syarat tambahan bagi program studi tertentu.',
                'Apakah semua PTN memiliki format portofolio yang sama?' => 'Tidak. Format, jenis tugas, dan ketentuan dapat berbeda mengikuti pedoman resmi yang berlaku pada tahun seleksi.',
                'Apakah boleh mengikuti bimbingan portofolio?' => 'Boleh. Bimbingan membantu memahami teknik, konsep, serta standar penilaian, selama karya yang dikumpulkan tetap hasil kerja peserta sendiri.',
                'Apa manfaat mengikuti bimbingan portofolio?' => "Beberapa manfaatnya:\n- Mendapat arahan dari mentor berpengalaman\n- Memahami karakter soal portofolio\n- Belajar teknik menggambar dan desain\n- Mendapat evaluasi karya secara berkala\n- Meningkatkan kualitas portofolio sebelum dikumpulkan",
                'Berapa lama waktu yang dibutuhkan untuk mempersiapkan portofolio?' => 'Idealnya antara 3–12 bulan, tergantung kemampuan awal dan intensitas latihan.',
                'Apakah latihan menggambar setiap hari penting?' => 'Ya. Latihan yang konsisten membantu meningkatkan kemampuan observasi, teknik, kreativitas, dan kecepatan menyelesaikan tugas portofolio.',
                'Bagaimana jika belum pernah belajar desain?' => 'Bukan masalah. Banyak peserta berhasil lolos karena memulai belajar dari dasar, berlatih secara teratur, dan mendapatkan bimbingan yang tepat.',
                'Apa yang harus diprioritaskan saat belajar portofolio?' => "Fokus pada:\n- Dasar menggambar\n- Perspektif\n- Komposisi\n- Anatomi sederhana (bila diperlukan)\n- Warna\n- Ide dan konsep desain\n- Penyajian karya",
                'Bagaimana mengetahui kualitas portofolio saya sudah cukup baik?' => 'Mintalah umpan balik dari guru, mentor, atau praktisi seni dan desain. Evaluasi rutin akan membantu menemukan kekurangan dan meningkatkan kualitas karya.',
                'Apa tips agar peluang lolos jurusan seni dan desain semakin besar?' => "- Jaga nilai rapor (untuk SNBP)\n- Persiapkan UTBK dengan serius (untuk SNBT)\n- Latihan portofolio secara konsisten\n- Pahami karakter program studi yang dipilih\n- Ikuti simulasi atau review portofolio\n- Susun strategi pemilihan program studi sesuai kemampuan dan tingkat persaingan\n- Selalu ikuti pedoman resmi portofolio dari SNPMB dan PTN tujuan",
            ],
        ];
    }
}
