<?php

/*
|--------------------------------------------------------------------------
| Konten Bimbel Gambar Villa Merah
|--------------------------------------------------------------------------
|
| PENTING: sejak ada halaman admin (/admin), situs membaca konten dari
| DATABASE. File ini hanya isi awal untuk `php artisan db:seed`
| (KontenSeeder, hanya mengisi tabel yang masih kosong).
| Mengubah file ini TIDAK mengubah situs; edit konten lewat /admin.
|
*/

return [

    'jam_layanan' => 'Senin – Minggu, 10.00 – 17.00',

    'cabang' => [
        'bandung' => [
            'nama' => 'Bandung (Pusat)',
            'alamat' => 'Jl. Anggrek No. 49, Bandung',
            'telepon' => '(022) 7102177',
            'wa' => '6285720070066',
            'wa_label' => '0857-2007-0066',
        ],
        'jakarta-selatan' => [
            'nama' => 'Jakarta Selatan',
            'alamat' => 'Jl. Gandaria I No. 9A, Kebayoran Baru, Jakarta Selatan',
            'telepon' => '(021) 7246725',
            'wa' => '6287881723674',
            'wa_label' => '0878-8172-3674',
        ],
        'jakarta-pusat' => [
            'nama' => 'Jakarta Pusat',
            'alamat' => 'Jl. Cempaka Putih Tengah I No. 35, Cempaka Putih, Jakarta Pusat',
            'telepon' => '(021) 29621989',
            'wa' => '6281311314446',
            'wa_label' => '0813-1131-4446',
        ],
    ],

    // Pendaftar kelas online diarahkan ke admin cabang ini.
    'cabang_online' => 'bandung',

    'sosial' => [
        'Instagram' => 'https://www.instagram.com/bimbelgambar_villamerah',
        'YouTube' => 'https://www.youtube.com/@BIMBELGAMBARVILLAMERAH',
        'Facebook' => 'https://www.facebook.com/bimbelgambarsenirupadesaindanarsitektur/',
    ],

    'program' => [
        [
            'kode' => 'srd-xii',
            'kategori' => 'Seni Rupa & Desain',
            'metode' => 'Offline',
            'jenis' => 'Reguler',
            'judul' => 'Kelas XII & Alumni',
            'ringkas' => 'Dari gambar dasar sampai lanjut, termasuk portofolio, gambar narasi (gambar suasana), gambar komposisi, dan karya bebas.',
            'paket' => ['Gold', 'Silver', 'Advance', 'Platinum', 'Hybrid', 'Bronze', 'Beasiswa*'],
            'sorotan' => 'Gold: 12 siswa per kelas + tambahan pembelajaran skolastik',
        ],
        [
            'kode' => 'srd-intensif',
            'kategori' => 'Seni Rupa & Desain',
            'metode' => 'Offline',
            'jenis' => 'Intensif',
            'judul' => 'Program Intensif per Jalur',
            'ringkas' => 'Latihan terfokus sesuai jalur yang kamu ambil, supaya persiapannya tepat sasaran.',
            'paket' => ['Intensif SNBP & SNBT', 'Intensif SNBP', 'Intensif SNBT', 'Intensif Seleksi Mandiri'],
            'sorotan' => 'Siap portofolio dan siap tes gambar',
        ],
        [
            'kode' => 'minat-seni',
            'kategori' => 'Seni Rupa & Desain',
            'metode' => 'Offline',
            'jenis' => 'Reguler',
            'judul' => 'Minat Seni Kelas X–XI',
            'ringkas' => 'Untuk yang ingin bersiap sejak dini, bahkan belum punya dasar menggambar sama sekali.',
            'paket' => ['Tatap muka', 'Online jangka pendek', 'Online jangka panjang'],
            'sorotan' => 'Mulai lebih awal, kenali minat jurusan',
        ],
        [
            'kode' => 'arsitektur',
            'kategori' => 'Arsitektur',
            'metode' => 'Offline',
            'jenis' => 'Reguler',
            'judul' => 'Hybrid Arsitektur Kelas XII',
            'ringkas' => 'Persiapan gambar untuk SAPPK ITB, Arsitektur UNPAR, dan kampus arsitektur lainnya.',
            'paket' => ['Gold', 'Silver', 'Minat Arsitektur X–XI', 'Intensif USM I/II/III UNPAR'],
            'sorotan' => 'Fokus gambar perspektif & ruang',
        ],
        [
            'kode' => 'online',
            'kategori' => 'Seni Rupa & Desain',
            'metode' => 'Online',
            'jenis' => 'Reguler',
            'judul' => 'Kelas Online (Live Google Meet)',
            'ringkas' => 'Belajar langsung dengan pengajar dari kota mana pun, tanpa harus pindah ke Bandung atau Jakarta.',
            'paket' => ['Gold XII', 'Minat Seni X–XI', 'Bronze', 'Beasiswa*', 'Online Arsitektur', 'SD & SMP'],
            'sorotan' => 'Live, bukan sekadar video rekaman',
        ],
        [
            'kode' => 'anak',
            'kategori' => 'Lainnya',
            'judul' => 'SD, SMP & Kursus Anak',
            'ringkas' => 'Kelas menggambar untuk anak dan remaja, plus Art Camp dan workshop.',
            'paket' => ['Program SD & SMP', 'Kursus gambar anak', 'Art Camp', 'Workshop'],
            'sorotan' => 'Kenalkan seni sejak kecil',
        ],
    ],

    // Acuan 2026. Cek ulang tiap tahun di snpmb.id dan admission.itb.ac.id.
    'jalur' => [
        [
            'nama' => 'SNBP',
            'penilaian' => 'Portofolio (template resmi SNPMB)',
            'jurusan' => 'Seni Rupa, DKV, Desain Interior, Desain Produk, Kriya',
            'waktu' => 'Februari, bersamaan pendaftaran SNBP',
        ],
        [
            'nama' => 'SNBT',
            'penilaian' => 'UTBK + portofolio (template resmi SNPMB)',
            'jurusan' => 'Seni Rupa, DKV, Desain Interior, Desain Produk, Kriya',
            'waktu' => 'Saat pendaftaran SNBT',
        ],
        [
            'nama' => 'Mandiri – jalur tes',
            'penilaian' => 'Tes gambar langsung, daring, waktu terbatas (contoh: SSU ITB)',
            'jurusan' => 'FSRD & Arsitektur',
            'waktu' => 'Sekitar Juni',
        ],
        [
            'nama' => 'Mandiri – non-tes',
            'penilaian' => 'Portofolio khusus kampus (contoh: SSU ITB berbasis rapor)',
            'jurusan' => 'FSRD & Arsitektur',
            'waktu' => 'Sekitar April – Mei',
        ],
    ],

    // Teks bawaan bagian beranda yang bisa diedit di admin (Teks & Info Situs).
    'teks_beranda' => [
        'karya_beranda' => [
            'label' => 'Karya siswa',
            'judul_awal' => 'Dari coretan pertama sampai',
            'judul_sorot' => 'portofolio',
            'judul_akhir' => '.',
            'tombol' => 'Lihat galeri',
            'keterangan_awal' => 'Contoh karya',
            'keterangan_tebal' => 'Gambar Narasi (Gambar Suasana)',
            'keterangan_akhir' => 'siswa Villa Merah.',
        ],
        'panduan_beranda' => [
            'label' => 'Panduan gratis',
            'judul_awal' => 'Biar nggak salah langkah menuju',
            'judul_sorot' => 'FSRD & Arsitektur',
            'judul_akhir' => '.',
            'deskripsi' => 'Tips portofolio, jadwal seleksi, dan pembahasan tes gambar dari tim pengajar Villa Merah. Baca dulu, putuskan kemudian.',
            'tombol' => 'Baca semua panduan',
        ],
        'testimoni_beranda' => [
            'label' => 'Kata alumni',
            'judul_awal' => 'Mereka sudah sampai di',
            'judul_sorot' => 'kampus impian',
            'judul_akhir' => '.',
            'tombol' => 'Semua testimoni',
        ],
        // Pita kuning "trial class" di bagian bawah setiap halaman publik.
        'cta_trial' => [
            'label' => 'Setiap Sabtu & Minggu',
            'judul' => 'Coba dulu di trial class akhir pekan ini.',
            'deskripsi' => 'Rasakan cara belajarnya, kenali jalur masukmu, lalu putuskan programnya.',
            'tombol' => 'Daftar Trial Class',
            'gambar' => null,
            'alt' => null,
        ],
    ],

    // Karya gambar narasi (gambar suasana) siswa (file di public/images/{nama}-800/1600.webp).
    // [TODO] Pastikan izin tiap siswa. Nama siswa & kampus bisa ditambahkan di 'keterangan'.
    'karya' => [
        ['nama' => 'karya-evakuasi-atap', 'judul' => 'Evakuasi di Atap', 'portrait' => true, 'alt' => 'Gambar pensil warga dievakuasi dari atap rumah saat banjir, dilihat dari sudut atas yang dramatis'],
        ['nama' => 'karya-penyelamat-bawah-air', 'judul' => 'Penyelamat Bawah Air', 'portrait' => true, 'alt' => 'Gambar pensil sosok berbaju batik menyelam menyelamatkan korban banjir di bawah perahu BNPB'],
        ['nama' => 'karya-tali-penyelamat', 'judul' => 'Tali Penyelamat', 'portrait' => true, 'alt' => 'Gambar pensil seorang perempuan menarik tali untuk menyelamatkan warga di atas reruntuhan banjir'],
        ['nama' => 'karya-pahlawan-gang-banjir', 'judul' => 'Pahlawan Gang Banjir', 'portrait' => true, 'alt' => 'Gambar pensil pahlawan berjubah berjalan di gang permukiman yang terendam banjir dan sampah'],
        ['nama' => 'karya-hutan-bakau', 'judul' => 'Penjaga Hutan Bakau', 'portrait' => false, 'alt' => 'Gambar pensil perempuan berhijab menanam bakau di pesisir, disaksikan warga kampung nelayan'],
        ['nama' => 'karya-banjir-kota', 'judul' => 'Banjir di Tengah Kota', 'portrait' => false, 'alt' => 'Gambar pensil warga kota panik melihat sosok penyedot air di antara gedung saat banjir'],
        ['nama' => 'karya-raksasa-penyedot-banjir', 'judul' => 'Raksasa Penyedot Banjir', 'portrait' => false, 'alt' => 'Gambar pensil robot raksasa menyedot banjir di kota sementara warga menyelamatkan ternak'],
        ['nama' => 'karya-gelembung-penyelamat', 'judul' => 'Gelembung Penyelamat', 'portrait' => false, 'alt' => 'Gambar pensil pahlawan melindungi korban banjir bandang dengan gelembung pelindung'],
        ['nama' => 'karya-penyedot-sampah-banjir', 'judul' => 'Penyedot Sampah Banjir', 'portrait' => false, 'alt' => 'Gambar pensil pahlawan perempuan menyedot air dan sampah banjir di permukiman padat'],
        ['nama' => 'karya-perahu-karet-smk', 'judul' => 'Perahu Karet', 'portrait' => false, 'alt' => 'Gambar pensil relawan dengan perahu karet mengevakuasi warga dan siswa saat banjir'],
        ['nama' => 'karya-pesta-kerbau', 'judul' => 'Pesta Kampung', 'portrait' => false, 'alt' => 'Gambar pensil anak-anak bermain di sekitar kerbau dalam suasana pesta kampung'],
        ['nama' => 'karya-gotong-royong-banjir', 'judul' => 'Gotong Royong Saat Banjir', 'portrait' => false, 'alt' => 'Gambar pensil warga saling membantu di jalan yang terendam banjir, ada mobil terbalik dan anak yang digendong'],
        ['nama' => 'karya-banjir-bandang-permukiman', 'judul' => 'Banjir Bandang di Permukiman', 'portrait' => false, 'alt' => 'Gambar pensil seorang ibu menyelamatkan anak-anak dari banjir bandang di antara warung yang roboh, dibantu petugas Satgas'],
        ['nama' => 'karya-misi-iron-girl', 'judul' => 'Misi Penyelamatan Iron Girl', 'portrait' => false, 'alt' => 'Gambar pensil dari sudut pandang layar helm pahlawan yang memindai warga korban banjir di kampung'],
        ['nama' => 'karya-tumpahan-gudang-tong', 'judul' => 'Tumpahan di Gudang Tong', 'portrait' => false, 'alt' => 'Gambar pensil kekacauan di gudang berisi tong kayu, tong pecah dan cairannya membanjiri lantai'],
        ['nama' => 'karya-sumbangan-banjir-palopo', 'judul' => 'Sumbangan Banjir Palopo', 'portrait' => false, 'alt' => 'Gambar pensil suasana jalan kota dengan pengumpul sumbangan banjir dan warga yang terjatuh di trotoar'],
        ['nama' => 'karya-portal-banjir', 'judul' => 'Portal di Tengah Banjir', 'portrait' => false, 'alt' => 'Gambar pensil pahlawan keluar dari portal untuk menolong pria dan anjing yang terseret arus banjir'],
        ['nama' => 'karya-bersama-basarnas', 'judul' => 'Bersama Basarnas', 'portrait' => false, 'alt' => 'Gambar pensil pahlawan perempuan menggendong anak melintasi banjir di samping perahu karet Basarnas'],
        ['nama' => 'karya-jaring-penyelamat', 'judul' => 'Jaring Penyelamat', 'portrait' => false, 'alt' => 'Gambar pensil dari sudut atas, pahlawan perempuan membawa anak sambil menembakkan jaring di atas permukiman banjir'],
        ['nama' => 'karya-penyerap-genangan', 'judul' => 'Penyerap Genangan', 'portrait' => false, 'alt' => 'Gambar pensil pahlawan berkostum menyerap genangan air dan sampah di permukiman, warga terkapar di sekitarnya'],
        ['nama' => 'karya-banjir-negeri-peri', 'judul' => 'Banjir di Negeri Peri', 'portrait' => false, 'alt' => 'Gambar pensil peri-peri kecil menyelamatkan diri dari banjir di antara jamur, tupai raksasa, dan burung'],
        ['nama' => 'karya-penyelamatan-robotik', 'judul' => 'Penyelamatan Robotik', 'portrait' => false, 'alt' => 'Gambar pensil berkomposisi pecah-pecah, lengan robot dan petugas menyelamatkan warga dari banjir'],
        ['nama' => 'karya-perisai-cahaya', 'judul' => 'Perisai Cahaya', 'portrait' => false, 'alt' => 'Gambar pensil pahlawan bertopeng melindungi seorang anak di dalam perisai cahaya di tengah reruntuhan'],
        ['nama' => 'karya-banjir-es-kutub', 'judul' => 'Banjir Es di Kutub', 'portrait' => false, 'alt' => 'Gambar pensil robot menolong warga desa kutub dari luapan air dan bongkahan es'],
        ['nama' => 'karya-gang-batagor', 'judul' => 'Gang Batagor', 'portrait' => false, 'alt' => 'Gambar pensil pahlawan berbaju zirah menyedot banjir di gang sempit dekat gerobak batagor, warga menonton dan merekam'],
        ['nama' => 'karya-raksasa-persimpangan', 'judul' => 'Raksasa di Persimpangan', 'portrait' => false, 'alt' => 'Gambar pensil sosok raksasa menahan mobil yang terseret banjir di persimpangan kota, warga berlarian'],
        // Tema lomba egrang (Des 2026). Situs yang sudah berjalan mendapatkannya lewat migrasi add_karya_egrang_to_galeri.
        ['nama' => 'suasana-egrang-01', 'judul' => 'Duel di Garis Finis', 'portrait' => false, 'alt' => 'Gambar pensil dua anak beradu egrang hingga bambunya patah di bawah spanduk finis, kucing dan penonton bersorak'],
        ['nama' => 'suasana-egrang-02', 'judul' => 'Ramadhan Night Fest', 'portrait' => false, 'alt' => 'Gambar pensil lomba egrang malam hari di bazar Ramadan kampung, warga tertawa di dekat warung dan masjid'],
        ['nama' => 'suasana-egrang-03', 'judul' => 'Soang Jadi Juara', 'portrait' => false, 'alt' => 'Gambar pensil tablet yang memutar video lomba egrang anak, seekor soang menerobos lintasan'],
        ['nama' => 'suasana-egrang-04', 'judul' => 'Juara Bertopeng', 'portrait' => false, 'alt' => 'Gambar pensil dari sudut bawah, anak bertopeng nomor 1 melangkah dengan egrang melewati garis finis di dekat gerobak bakso'],
        ['nama' => 'suasana-egrang-05', 'judul' => 'Classmeeting Egrang', 'portrait' => false, 'alt' => 'Gambar pensil lomba egrang classmeeting sekolah, ujung bambu besar di latar depan dan kucing merunduk'],
        ['nama' => 'suasana-egrang-06', 'judul' => 'Egrang di Sekolah Zaman Belanda', 'portrait' => false, 'alt' => 'Gambar pensil anak bersarung menang lomba egrang di depan gedung sekolah zaman kolonial, lawannya terjatuh'],
        ['nama' => 'suasana-egrang-07', 'judul' => 'Lomba Egrang di Desa', 'portrait' => false, 'alt' => 'Gambar pensil anak-anak desa berlomba egrang di jalan becek, satu peserta terpeleset di dekat rumah panggung'],
        ['nama' => 'suasana-egrang-08', 'judul' => 'Katak di Lintasan', 'portrait' => false, 'alt' => 'Gambar pensil sudut pandang ekstrem kaki raksasa di atas egrang dengan seekor katak melompat, peserta lain di belakang'],
        ['nama' => 'suasana-egrang-09', 'judul' => 'Sorak Warga', 'portrait' => false, 'alt' => 'Gambar pensil anak melangkah percaya diri dengan egrang sementara lawannya jatuh, warga bersorak di kiri dan kanan'],
        ['nama' => 'suasana-egrang-10', 'judul' => 'Egrang Berpasangan', 'portrait' => false, 'alt' => 'Gambar pensil vertikal lomba egrang berpasangan di desa, satu pasangan terjatuh di dekat garis finis'],
        ['nama' => 'suasana-egrang-11', 'judul' => 'Festival Egrang Sekolah Dasar', 'portrait' => false, 'alt' => 'Gambar pensil anak nomor 2 tersenyum membawa egrang ke arah penonton di festival egrang sekolah dasar'],
        ['nama' => 'suasana-egrang-12', 'judul' => 'Di Bawah Langit Berawan', 'portrait' => false, 'alt' => 'Gambar pensil peserta egrang berjatuhan di jalan desa di bawah langit berawan yang melengkung'],
        ['nama' => 'suasana-egrang-13', 'judul' => 'Pemenang Egrang Kampung', 'portrait' => false, 'alt' => 'Gambar pensil keluarga bersorak dari dapur rumah saat lomba egrang HUT RI di kampung'],
        ['nama' => 'suasana-egrang-14', 'judul' => 'Pertandingan Egrang Desa', 'portrait' => false, 'alt' => 'Gambar pensil anak bernomor 01 terjatuh menyentuh pita finis lomba egrang desa, warga dan kucing di sekitarnya'],
        ['nama' => 'suasana-egrang-15', 'judul' => 'Lomba Egrang Kelompok', 'portrait' => false, 'alt' => 'Gambar pensil lomba egrang antarkelompok di lapangan, penonton di latar depan terkejut dan menangis'],
        ['nama' => 'suasana-egrang-16', 'judul' => 'Kenangan di Layar Laptop', 'portrait' => false, 'alt' => 'Gambar pensil layar laptop menampilkan foto lomba egrang dengan jendela peringatan hapus file'],
        ['nama' => 'suasana-egrang-17', 'judul' => 'Culture Day Sekolah', 'portrait' => false, 'alt' => 'Gambar pensil siswa terjatuh dari egrang saat Culture Day sekolah, teman dan guru menonton'],
        ['nama' => 'suasana-egrang-18', 'judul' => 'Egrang Barong', 'portrait' => false, 'alt' => 'Gambar pensil penari egrang bertopeng barong di depan gapura bergaya Bali, direkam penonton'],
    ],

    // Foto kegiatan Art Camp (file di public/images/{nama}-800/1600.webp).
    // 'beranda' => true menampilkan foto itu juga di Beranda.
    'art_camp' => [
        ['nama' => 'artcamp-sosialisasi-snpmb', 'judul' => 'Sosialisasi SNPMB 2026', 'beranda' => true, 'alt' => 'Ratusan peserta Art Camp di aula menyimak sosialisasi SNPMB 2026 tentang SNBP, SNBT, dan Seleksi Mandiri'],
        ['nama' => 'artcamp-membuat-maket', 'judul' => 'Workshop maket arsitektur', 'beranda' => true, 'alt' => 'Peserta Art Camp membuat maket arsitektur dari karton di bawah spanduk Bimbel Gambar Villa Merah, didampingi pengajar'],
        ['nama' => 'artcamp-sharing-seniman', 'judul' => 'Sharing bersama seniman', 'beranda' => true, 'alt' => 'Para seniman berbagi pengalaman di panggung Art Camp di depan layar berisi karya mural'],
        ['nama' => 'artcamp-pendampingan-maket', 'judul' => 'Pendampingan langsung', 'beranda' => false, 'alt' => 'Pengajar membantu siswa merakit potongan maket di meja kerja Art Camp'],
        ['nama' => 'artcamp-detail-maket', 'judul' => 'Detail maket', 'beranda' => false, 'alt' => 'Siswa menempelkan dinding maket ruang dari karton putih dengan teliti'],
        ['nama' => 'artcamp-maket-bersama', 'judul' => 'Eksplorasi bentuk', 'beranda' => false, 'alt' => 'Siswa Art Camp membuat sketsa dan maket bentuk lengkung serta pelengkung dari karton'],
        ['nama' => 'artcamp-materi-utbk', 'judul' => 'Materi UTBK SNBT', 'beranda' => false, 'alt' => 'Pemateri menjelaskan susunan Tes Potensi Skolastik UTBK SNBT di layar besar'],
        ['nama' => 'artcamp-parameter-penilaian', 'judul' => 'Parameter penilaian SNBT & Mandiri', 'beranda' => false, 'alt' => 'Pemateri menjelaskan perbedaan parameter penilaian SNBT dan Seleksi Mandiri, termasuk portofolio dan tes gambar'],
        ['nama' => 'artcamp-sesi-pidi-baiq', 'judul' => 'Sesi bersama Pidi Baiq', 'beranda' => false, 'alt' => 'Peserta menyimak sesi Art Camp dengan layar bergambar Pidi Baiq di aula berjendela kaca'],
        ['nama' => 'artcamp-melukis-kaos', 'judul' => 'Workshop melukis kaos', 'beranda' => false, 'alt' => 'Peserta Art Camp melukis kaos putih dengan krayon di area terbuka yang rimbun'],
    ],

    // Video dari kanal resmi youtube.com/@BIMBELGAMBARVILLAMERAH (judul dari YouTube).
    // 'beranda' => true menampilkan video itu juga di Beranda.
    'video_testimoni' => [
        ['id' => 'xW56jOq41I4', 'judul' => 'Testimoni Siswa dan Orang Tua Siswa', 'label' => 'Siswa & Orang Tua', 'beranda' => true],
        ['id' => 'GqapkwiZl1Y', 'judul' => 'Testimoni Siswa Program Kelas Arsitektur', 'label' => 'Arsitektur', 'beranda' => true],
        ['id' => 'WhFLgUtzmeM', 'judul' => 'Bimbel Gambar Villa Merah menurut Pidi Baiq', 'label' => 'Pengajar', 'beranda' => true],
        ['id' => '9mUgVrS4K9Y', 'judul' => 'Bimbel Gambar Villa Merah di Mata Praktisi Seni', 'label' => 'Praktisi Seni', 'beranda' => false],
        ['id' => 'dicNR8qICHg', 'judul' => 'Testimoni Siswa Program Platinum', 'label' => 'Platinum', 'beranda' => false],
        ['id' => 'eca-ueLJzMc', 'judul' => 'Testimoni Siswa Program Platinum', 'label' => 'Platinum', 'beranda' => false],
        ['id' => 'ky_hUc_KN8E', 'judul' => 'Testimoni Siswa Program Platinum', 'label' => 'Platinum', 'beranda' => false],
        ['id' => 'Ky-7ZPraUXE', 'judul' => 'Testimoni Siswa Program Platinum', 'label' => 'Platinum', 'beranda' => false],
        ['id' => 'qnydmZbEx2Y', 'judul' => 'Testimoni Siswa Program Platinum', 'label' => 'Platinum', 'beranda' => false],
    ],

    // Data kelulusan. JANGAN diisi angka perkiraan: hanya data hasil rekap admin.
    // 'nilai' => null akan tampil sebagai "Data menyusul" (dan tanda TODO).
    'kelulusan' => [
        'periode' => '[TODO: tahun seleksi, mis. 2026]',
        'statistik' => [
            ['nilai' => null, 'label' => 'Alumni diterima PTN'],
            ['nilai' => null, 'label' => 'Diterima FSRD ITB'],
            ['nilai' => null, 'label' => 'Diterima Arsitektur'],
            ['nilai' => null, 'label' => 'Kampus tujuan'],
        ],
        // Kampus yang tercatat dari testimoni resmi di bimbelgambar.id. Tambahkan dari rekap admin.
        'kampus' => ['FSRD ITB', 'Seni Murni ISI', '[TODO: SAPPK ITB]', '[TODO: Arsitektur UNPAR]', '[TODO: kampus lain]'],
        // Contoh baris. Hanya isi dengan izin siswa. 'jalur': SNBP / SNBT / Mandiri.
        'alumni' => [
            ['nama' => 'Kayla', 'kampus' => 'ITB', 'jurusan' => 'FSRD', 'jalur' => '[TODO]', 'tahun' => '[TODO]'],
            ['nama' => 'Sarasvati Sekar', 'kampus' => 'ITB', 'jurusan' => 'FSRD', 'jalur' => '[TODO]', 'tahun' => '[TODO]'],
            ['nama' => 'Respati Indraswari', 'kampus' => 'ISI', 'jurusan' => 'Seni Murni', 'jalur' => '[TODO]', 'tahun' => '[TODO]'],
        ],
    ],

    // [TODO] Salin kutipan asli dari bimbelgambar.id/testimoni dan pastikan izin siswa.
    'testimoni' => [
        ['nama' => 'Kayla', 'hasil' => 'Diterima FSRD ITB', 'kutipan' => null],
        ['nama' => 'Sarasvati Sekar', 'hasil' => 'Diterima FSRD ITB', 'kutipan' => null],
        ['nama' => 'Respati Indraswari', 'hasil' => 'Diterima Seni Murni ISI', 'kutipan' => null],
        ['nama' => 'Anvilia S', 'hasil' => '[TODO: kampus & jurusan]', 'kutipan' => null],
        ['nama' => 'Alya Hamima', 'hasil' => '[TODO: kampus & jurusan]', 'kutipan' => null],
        ['nama' => 'Jonathan Phibert', 'hasil' => '[TODO: kampus & jurusan]', 'kutipan' => null],
    ],

    'faq' => [
        [
            'tanya' => 'Saya belum bisa menggambar sama sekali. Bisa ikut?',
            'jawab' => 'Bisa. Kurikulum dimulai dari gambar dasar. Kemampuan menggambar bisa dilatih, bukan bakat semata. Untuk kelas X–XI ada program Minat Seni yang memang dirancang dari nol.',
        ],
        [
            'tanya' => 'Apa bedanya portofolio dan tes gambar?',
            'jawab' => 'Bentuk penilaian ditentukan oleh jalur masuk. SNBP dan SNBT memakai portofolio dengan template resmi SNPMB. Jalur mandiri tertentu (misalnya SSU ITB jalur tes) memakai tes gambar langsung dengan waktu terbatas.',
        ],
        [
            'tanya' => 'Apakah jurusan Arsitektur pakai portofolio SNPMB?',
            'jawab' => 'Tidak. Arsitektur tidak termasuk kelompok portofolio SNPMB. Penilaian gambar untuk Arsitektur muncul di jalur mandiri, misalnya USM UNPAR atau SSU ITB.',
        ],
        [
            'tanya' => 'Kapan trial class diadakan?',
            'jawab' => 'Trial class ada setiap Sabtu dan Minggu. Isi form pendaftaran, lalu admin cabang akan mengonfirmasi jadwal lewat WhatsApp.',
        ],
        [
            'tanya' => 'Saya di luar Bandung dan Jakarta. Bagaimana?',
            'jawab' => 'Ikut kelas online lewat live Google Meet. Pengajarnya sama, dan kamu bisa konsultasi langsung.',
        ],
    ],

];
