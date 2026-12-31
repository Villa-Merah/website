@php
    use App\Support\LaporanPeriode as L;

    /** @var \App\Support\PeriodeDashboard $periode */
    $navy = '#0A1A4B';
    $kuning = '#FCCB2A';
    $warnaJenis = ['positif' => '#1E8E5A', 'perhatian' => '#C2410C', 'info' => '#1B398F'];
    $labelJenis = ['positif' => 'Positif', 'perhatian' => 'Perhatian', 'info' => 'Info'];
    $nilaiKpi = fn (array $k): string => $k['format'] === 'persen' ? L::persen($k['nilai']) : L::angka($k['nilai']);
    $maksTren = max(1, collect($tren['data'])->max('pengunjung'));
    $maksTrenLead = max(1, collect($tren['data'])->max('lead'));
    $maksHari = max(1, max($perHari ?: [0]));
    $maksJam = max(1, max($perJam ?: [0]));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Kinerja Website bimbelgambar.id {{ $periode->label() }}</title>
<style>
    @page { margin: 22mm 16mm 18mm 16mm; }
    @page :first { margin: 0; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1F2A44; line-height: 1.45; }
    h1, h2, h3 { color: {{ $navy }}; margin: 0; }
    h2 { font-size: 14pt; padding-bottom: 4px; border-bottom: 2.5px solid {{ $kuning }}; margin: 0 0 10px; }
    h2 .no { color: {{ $navy }}; background: {{ $kuning }}; padding: 1px 6px; margin-right: 6px; }
    h3 { font-size: 10.5pt; margin: 12px 0 6px; }
    p { margin: 0 0 6px; }
    .muted { color: #5B6785; }
    .kecil { font-size: 7.8pt; }
    .halaman-baru { page-break-before: always; }
    .tanpa-pecah { page-break-inside: avoid; }

    table { width: 100%; border-collapse: collapse; }
    table.data th { background: {{ $kuning }}; color: {{ $navy }}; font-weight: bold; text-align: left; padding: 5px 6px; font-size: 8.3pt; }
    table.data td { padding: 4.5px 6px; border-bottom: 0.6px solid #D5DBEA; vertical-align: top; }
    table.data tr:nth-child(even) td { background: #F3F5FF; }
    table.data td.kunci { font-weight: bold; color: {{ $navy }}; }
    .kanan { text-align: right; }
    .tengah { text-align: center; }

    .bar-luar { background: #E4E8F4; height: 9px; width: 100%; }
    .bar { background: {{ $navy }}; height: 9px; }
    .bar.kuning { background: {{ $kuning }}; }

    /* Sampul */
    .sampul { background: {{ $navy }}; color: #F3F5FF; padding: 40mm 18mm 0; height: 254mm; }
    .sampul h1 { color: #F3F5FF; font-size: 30pt; line-height: 1.15; margin-top: 18mm; }
    .sampul .sorot { color: {{ $kuning }}; }
    .sampul .label { background: {{ $kuning }}; color: {{ $navy }}; font-weight: bold; padding: 4px 10px; font-size: 9pt; letter-spacing: 1px; }
    .sampul .info td { color: #C3CBE3; padding: 3px 0; font-size: 10pt; }
    .sampul .info td.n { color: #F3F5FF; font-weight: bold; }
    .sampul .garis { border-top: 1px solid #2E3F72; margin: 12mm 0 6mm; }

    /* Kartu KPI */
    table.kpi td.sel { width: 25%; padding: 4px; }
    .kartu { border: 0.8px solid #C3CBE3; border-top: 3px solid {{ $navy }}; padding: 7px 8px; height: 58px; }
    .kartu .nama { font-size: 7.6pt; color: #5B6785; text-transform: uppercase; letter-spacing: .3px; }
    .kartu .nilai { font-size: 16pt; font-weight: bold; color: {{ $navy }}; line-height: 1.2; }
    .naik { color: #1E8E5A; font-weight: bold; }
    .turun { color: #C2410C; font-weight: bold; }

    .kotak { border: 0.8px solid #C3CBE3; border-left: 4px solid {{ $kuning }}; padding: 8px 10px; background: #F7F8FD; }
    .kotak ul { margin: 0; padding-left: 14px; }
    .kotak li { margin-bottom: 3px; }

    .insight { border: 0.8px solid #D5DBEA; border-left-width: 4px; padding: 4px 8px; margin-bottom: 4px; line-height: 1.35; }
    .insight .tag { font-size: 7pt; font-weight: bold; color: #fff; padding: 1px 5px; }
    .lencana { font-size: 7.4pt; font-weight: bold; color: #fff; padding: 1px 6px; }

    .grafik td { vertical-align: bottom; padding: 0 1.5px; }
    .grafik .batang { background: {{ $navy }}; }
    .grafik .batang-lead { background: {{ $kuning }}; }
</style>
</head>
<body>

{{-- ============ SAMPUL ============ --}}
<div class="sampul">
    <img src="{{ public_path('images/logo-villa-merah-512.png') }}" style="width: 22mm; height: 22mm; background: #F3F5FF; padding: 2mm;" alt="">
    <h1>Laporan <span class="sorot">Kinerja</span> Website<br>bimbelgambar.id</h1>
    <p style="font-size: 12pt; color: #C3CBE3; margin-top: 4mm;">Bimbel Gambar Villa Merah</p>
    <div class="garis"></div>
    <span class="label">PERIODE LAPORAN</span>
    <table class="info" style="margin-top: 5mm; width: 70%;">
        <tr><td style="width: 38%;">Periode</td><td class="n">{{ $periode->label() }} ({{ $periode->jumlahHari() }} hari)</td></tr>
        <tr><td>Pembanding</td><td class="n">{{ $pembanding->label() }}</td></tr>
        <tr><td>Dibuat</td><td class="n">{{ $dibuat->translatedFormat('d F Y, H.i') }} WIB</td></tr>
    </table>
    <div class="garis"></div>
    <p style="color: #C3CBE3; font-size: 9pt; width: 75%;">Isi laporan: ringkasan, hasil (lead, corong konversi, profil calon siswa, trafik website, konten &amp; promosi), insight, analisa perbaikan, dan rekomendasi pengembangan.</p>
</div>

{{-- ============ 1. RINGKASAN ============ --}}
<div class="halaman-baru"></div>
<h2><span class="no">1</span>Ringkasan Eksekutif</h2>

<table class="kpi">
    @foreach (collect($kpi)->chunk(4) as $baris)
        <tr>
            @foreach ($baris as $k)
                <td class="sel">
                    <div class="kartu">
                        <div class="nama">{{ $k['nama'] }}</div>
                        <div class="nilai">{{ $nilaiKpi($k) }}</div>
                        <div class="kecil">
                            @if ($k['perubahan'] === null)
                                <span class="naik">Baru tercatat</span>
                            @elseif ($k['pembandingKecil'] && $k['perubahan'] != 0)
                                <span class="{{ $k['perubahan'] > 0 ? 'naik' : 'turun' }}">{{ $k['perubahan'] > 0 ? '▲ naik' : '▼ turun' }}</span>
                            @elseif ($k['perubahan'] == 0)
                                <span class="muted">Stabil</span>
                            @else
                                <span class="{{ $k['perubahan'] > 0 ? 'naik' : 'turun' }}">{{ $k['perubahan'] > 0 ? '▲' : '▼' }} {{ L::persen(abs($k['perubahan'])) }}</span>
                            @endif
                            <span class="muted">vs {{ $k['format'] === 'persen' ? L::persen($k['lalu']) : L::angka($k['lalu']) }}</span>
                        </div>
                    </div>
                </td>
            @endforeach
        </tr>
    @endforeach
</table>

<h3>Poin utama</h3>
<div class="kotak">
    <ul>
        @foreach ($ringkasan as $poin)
            <li>{{ $poin }}</li>
        @endforeach
    </ul>
</div>

@if ($catatan)
    <h3>Catatan pengelola</h3>
    <div class="kotak">{!! nl2br(e($catatan)) !!}</div>
@endif

<h3>Tren pengunjung &amp; lead (per {{ $tren['satuan'] }})</h3>
<table class="grafik" style="height: 120px;">
    <tr>
        @foreach ($tren['data'] as $t)
            <td style="height: 120px;">
                <table style="width: 100%;"><tr>
                    <td style="vertical-align: bottom; padding: 0;"><div class="batang" style="height: {{ max(1, round($t['pengunjung'] / $maksTren * 110)) }}px;"></div></td>
                    <td style="vertical-align: bottom; padding: 0;"><div class="batang-lead" style="height: {{ max(1, round($t['lead'] / $maksTrenLead * 110)) }}px;"></div></td>
                </tr></table>
            </td>
        @endforeach
    </tr>
    <tr>
        @foreach ($tren['data'] as $i => $t)
            <td class="tengah" style="font-size: 6.2pt; color: #5B6785; padding-top: 2px;">{{ count($tren['data']) > 16 && $i % 2 ? '' : $t['label'] }}</td>
        @endforeach
    </tr>
</table>
<p class="kecil muted" style="margin-top: 4px;">
    <span style="background: {{ $navy }}; padding: 0 6px;">&nbsp;</span> Pengunjung (maks. {{ L::angka($maksTren) }})
    &nbsp;&nbsp;<span style="background: {{ $kuning }}; padding: 0 6px;">&nbsp;</span> Lead (maks. {{ L::angka($maksTrenLead) }}) · tinggi batang diskalakan terpisah.
</p>

{{-- ============ 2. HASIL: LEAD & KONVERSI ============ --}}
<div class="halaman-baru"></div>
<h2><span class="no">2</span>Hasil: Lead &amp; Konversi</h2>

<h3>Corong konversi</h3>
<table class="data tanpa-pecah">
    <tr><th style="width: 24%;">Tahap</th><th class="kanan" style="width: 10%;">Jumlah</th><th style="width: 36%;">Dari lead masuk</th><th class="kanan" style="width: 15%;">% dari lead</th><th class="kanan">Lanjut dari tahap sebelumnya</th></tr>
    @foreach ($corong as $c)
        <tr>
            <td class="kunci">{{ $c['tahap'] }}</td>
            <td class="kanan">{{ L::angka($c['jumlah']) }}</td>
            <td>@if ($c['tahap'] !== 'Pengunjung website')<div class="bar-luar"><div class="bar kuning" style="width: {{ min(100, $c['persenAwal']) }}%;"></div></div>@endif</td>
            <td class="kanan">{{ $c['tahap'] === 'Pengunjung website' ? '–' : L::persen($c['persenAwal']) }}</td>
            <td class="kanan">{{ $c['persenTahapSebelumnya'] === null ? '–' : L::persen($c['persenTahapSebelumnya']) }}</td>
        </tr>
    @endforeach
</table>
<p class="kecil muted" style="margin-top: 4px;">Tahap dihitung dari status lead yang diisi admin/CS. Lead yang statusnya belum diperbarui tetap terhitung "Lead masuk" saja.</p>

<div class="tanpa-pecah">
<h3>Status lead periode ini</h3>
@include('filament.laporan.tabel-rincian', ['baris' => $status, 'judul' => 'Status', 'tanpaKonversi' => true])
</div>

<div class="tanpa-pecah">
<h3>Per sumber lead</h3>
@include('filament.laporan.tabel-rincian', ['baris' => $perSumber, 'judul' => 'Sumber'])
</div>

<div class="tanpa-pecah">
<h3>Per cabang</h3>
@include('filament.laporan.tabel-rincian', ['baris' => $perCabang, 'judul' => 'Cabang'])
</div>

<div class="kotak tanpa-pecah" style="margin-top: 10px;">
    <strong>Lead tertunda (semua periode):</strong>
    @if ($tertunda['jumlah'] > 0)
        {{ $tertunda['jumlah'] }} lead berstatus "Baru" lebih dari 24 jam, yang tertua masuk {{ $tertunda['tertua']->setTimezone('Asia/Jakarta')->translatedFormat('d M Y') }}.
    @else
        tidak ada. Semua lead sudah ditindaklanjuti dalam 24 jam.
    @endif
</div>

{{-- ============ 3. PROFIL CALON SISWA ============ --}}
<div class="halaman-baru"></div>
<h2><span class="no">3</span>Hasil: Profil Calon Siswa</h2>

<table>
    <tr>
        <td style="width: 50%; vertical-align: top; padding-right: 6px;">
            <h3>Kelas</h3>
            @include('filament.laporan.tabel-rincian', ['baris' => $perKelas, 'judul' => 'Kelas'])
        </td>
        <td style="width: 50%; vertical-align: top; padding-left: 6px;">
            <h3>Minat jurusan</h3>
            @include('filament.laporan.tabel-rincian', ['baris' => $perMinat, 'judul' => 'Minat'])
            <h3>Pengisi form</h3>
            @include('filament.laporan.tabel-rincian', ['baris' => $perPeran, 'judul' => 'Peran'])
        </td>
    </tr>
</table>

<h3>Waktu lead masuk (WIB)</h3>
<table>
    <tr>
        <td style="width: 50%; vertical-align: top; padding-right: 6px;">
            <table class="data">
                <tr><th style="width: 30%;">Hari</th><th></th><th class="kanan" style="width: 14%;">Lead</th></tr>
                @foreach ($perHari as $nama => $n)
                    <tr><td class="kunci">{{ $nama }}</td><td><div class="bar-luar"><div class="bar" style="width: {{ round($n / $maksHari * 100) }}%;"></div></div></td><td class="kanan">{{ $n }}</td></tr>
                @endforeach
            </table>
        </td>
        <td style="width: 50%; vertical-align: top; padding-left: 6px;">
            <table class="data">
                <tr><th style="width: 34%;">Jam</th><th></th><th class="kanan" style="width: 14%;">Lead</th></tr>
                @foreach ($perJam as $nama => $n)
                    <tr><td class="kunci">{{ $nama }}</td><td><div class="bar-luar"><div class="bar" style="width: {{ round($n / $maksJam * 100) }}%;"></div></div></td><td class="kanan">{{ $n }}</td></tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>

{{-- ============ 4. TRAFIK WEBSITE ============ --}}
<div class="halaman-baru"></div>
<h2><span class="no">4</span>Hasil: Trafik Website</h2>

<div class="tanpa-pecah">
<h3>Kualitas trafik per sumber</h3>
<table class="data">
    <tr><th>Sumber</th><th class="kanan" style="width: 14%;">Pengunjung</th><th class="kanan" style="width: 10%;">Porsi</th><th class="kanan" style="width: 17%;">Hanya 1 halaman</th><th class="kanan" style="width: 11%;">Klik WA</th><th class="kanan" style="width: 17%;">Klik WA / 1.000</th></tr>
    @forelse ($kualitasTrafik as $s)
        <tr><td class="kunci">{{ $s['nama'] }}</td><td class="kanan">{{ L::angka($s['pengunjung']) }}</td><td class="kanan">{{ L::persen($s['persen']) }}</td><td class="kanan">{{ L::persen($s['satuHalaman']) }}</td><td class="kanan">{{ L::angka($s['klikWa']) }}</td><td class="kanan">{{ L::desimal($s['klikPerSeribu']) }}</td></tr>
    @empty
        <tr><td colspan="6" class="muted">Belum ada kunjungan.</td></tr>
    @endforelse
</table>
<p class="kecil muted" style="margin-top: 4px;">"Hanya 1 halaman" = pengunjung yang langsung pergi tanpa membuka halaman lain. Makin tinggi, makin kecil kemungkinan mereka tertarik. Lead dari form belum bisa dirinci per sumber.</p>
</div>

<table>
    <tr>
        <td style="width: 50%; vertical-align: top; padding-right: 6px;">
            <h3>Klik WhatsApp per tujuan</h3>
            <table class="data">
                <tr><th>Cabang / nomor</th><th class="kanan" style="width: 16%;">Klik</th><th class="kanan" style="width: 22%;">Pengunjung</th></tr>
                @forelse ($klikWaPerCabang as $w)
                    <tr><td class="kunci">{{ $w['cabang'] }}</td><td class="kanan">{{ L::angka($w['klik']) }}</td><td class="kanan">{{ L::angka($w['orang']) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">Belum ada klik WhatsApp.</td></tr>
                @endforelse
            </table>
        </td>
        <td style="width: 50%;"></td>
    </tr>
</table>

<h3>Halaman paling banyak dibuka</h3>
<table class="data">
    <tr><th>Halaman</th><th class="kanan" style="width: 15%;">Tayangan</th><th class="kanan" style="width: 15%;">Pengunjung</th></tr>
    @forelse ($halamanTeratas as $h)
        <tr><td class="kunci">{{ \Illuminate\Support\Str::limit($h['path'], 70) }}</td><td class="kanan">{{ L::angka($h['tayangan']) }}</td><td class="kanan">{{ L::angka($h['unik']) }}</td></tr>
    @empty
        <tr><td colspan="3" class="muted">Belum ada kunjungan.</td></tr>
    @endforelse
</table>

{{-- ============ 5. KONTEN & PROMOSI ============ --}}
<h2 style="margin-top: 18px;"><span class="no">5</span>Hasil: Konten &amp; Promosi</h2>
<table>
    <tr>
        <td style="width: 55%; vertical-align: top; padding-right: 6px;">
            <h3>Artikel paling dibaca di periode ini</h3>
            <table class="data">
                <tr><th>Judul</th><th class="kanan" style="width: 20%;">Tayangan</th></tr>
                @forelse ($artikel['teratas'] as $a)
                    <tr><td>{{ \Illuminate\Support\Str::limit($a['judul'], 60) }}</td><td class="kanan">{{ L::angka($a['tayangan']) }}</td></tr>
                @empty
                    <tr><td colspan="2" class="muted">Belum ada artikel yang dibaca.</td></tr>
                @endforelse
            </table>
            <p class="kecil muted" style="margin-top: 4px;">Artikel terbit di periode ini: <strong>{{ $artikel['terbitPeriode'] }}</strong> · artikel terakhir: {{ $artikel['hariSejakTerakhir'] === null ? 'belum ada' : $artikel['hariSejakTerakhir'].' hari lalu' }}.</p>
        </td>
        <td style="width: 45%; vertical-align: top; padding-left: 6px;">
            <h3>Kesehatan konten (saat ini)</h3>
            <table class="data">
                <tr><td class="kunci">Artikel terbit</td><td class="kanan">{{ $kesehatan['artikelTerbit'] }}</td></tr>
                <tr><td class="kunci">Rata-rata skor E-E-A-T</td><td class="kanan">{{ $kesehatan['rataSkor'] === null ? '–' : $kesehatan['rataSkor'].'/100' }}</td></tr>
                <tr><td class="kunci">Testimoni tanpa kutipan</td><td class="kanan">{{ $kesehatan['testimoniTanpaKutipan'] }}</td></tr>
                <tr><td class="kunci">Data kelulusan kosong</td><td class="kanan">{{ $kesehatan['dataKelulusanKosong'] }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<h3>Promo &amp; pop-up (kumulatif sejak dibuat)</h3>
<table class="data">
    <tr><th>Promo</th><th style="width: 14%;">Status</th><th class="kanan" style="width: 13%;">Tampil</th><th class="kanan" style="width: 11%;">Klik</th><th class="kanan" style="width: 11%;">CTR</th></tr>
    @forelse ($promo as $p)
        <tr><td class="kunci">{{ $p['nama'] }}</td><td>{{ $p['status'] }}</td><td class="kanan">{{ L::angka($p['tampil']) }}</td><td class="kanan">{{ L::angka($p['klik']) }}</td><td class="kanan">{{ $p['ctr'] === null ? '–' : L::persen($p['ctr']) }}</td></tr>
    @empty
        <tr><td colspan="5" class="muted">Belum ada promo.</td></tr>
    @endforelse
</table>

{{-- ============ 6. INSIGHT ============ --}}
<div class="halaman-baru"></div>
<h2><span class="no">6</span>Insight</h2>
<p class="muted">Temuan otomatis dari data periode ini, dibandingkan dengan periode sebelumnya.</p>
@foreach ($insight as $i)
    <div class="insight tanpa-pecah" style="border-left-color: {{ $warnaJenis[$i['jenis']] }};">
        <span class="tag" style="background: {{ $warnaJenis[$i['jenis']] }};">{{ strtoupper($labelJenis[$i['jenis']]) }}</span>
        <strong style="color: {{ $navy }};">&nbsp;{{ $i['judul'] }}</strong>
        <div style="margin-top: 2px;">{{ $i['isi'] }}</div>
    </div>
@endforeach

{{-- ============ 7. PERBAIKAN ============ --}}
<div class="halaman-baru"></div>
<h2><span class="no">7</span>Analisa Perbaikan</h2>
<p class="muted">Masalah yang terlihat di periode ini dan langkah memperbaikinya.</p>
@include('filament.laporan.tabel-rekomendasi', ['baris' => $perbaikan, 'kosong' => 'Tidak ada masalah menonjol di periode ini. Pertahankan proses yang berjalan.'])

{{-- ============ 8. PENGEMBANGAN ============ --}}
<div class="halaman-baru"></div>
<h2><span class="no">8</span>Rekomendasi Pengembangan</h2>
<p class="muted">Peluang untuk menumbuhkan jumlah dan kualitas pendaftar.</p>
@include('filament.laporan.tabel-rekomendasi', ['baris' => $pengembangan, 'kosong' => 'Belum ada rekomendasi.'])

{{-- ============ 9. CATATAN METODE ============ --}}
<h2 style="margin-top: 18px;"><span class="no">9</span>Catatan Metode</h2>
<ul class="muted" style="padding-left: 14px; font-size: 7.2pt; line-height: 1.3; margin: 0;">
    <li>Lead dihitung dari tanggal masuk dalam periode; statusnya mengikuti kondisi saat laporan dibuat.</li>
    <li>Pengunjung = pengunjung unik per hari yang dijumlahkan (tanpa cookie); bot dan admin tidak dihitung.</li>
    <li>Konversi form = lead dari form website ÷ pengunjung. Lead WA, Instagram, dan datang langsung tidak berasal dari kunjungan yang tercatat.</li>
    <li>Pembanding = periode sebelumnya dengan jumlah hari yang sama ({{ $pembanding->label() }}).</li>
    <li>Profil, waktu ramai, dan perbandingan per kelompok baru ditampilkan bila ada minimal 3 lead. Perubahan dari angka pembanding di bawah 20 ditulis "naik/turun dari", bukan persen.</li>
    <li>Kualitas trafik: "hanya 1 halaman" dihitung per pengunjung per hari; klik WA per sumber mengikuti asal kunjungan saat tombol WA diklik.</li>
    <li>Insight dan rekomendasi disusun otomatis dari aturan sederhana; tinjau kembali sebelum diambil keputusan.</li>
</ul>

</body>
</html>
