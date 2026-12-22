<?php

namespace App\Support;

use App\Filament\Resources\Pendaftarans\PendaftaranResource;
use App\Models\Artikel;
use App\Models\KlikWhatsapp;
use App\Models\Kunjungan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Promo;
use App\Models\Testimoni;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Data laporan per periode untuk PDF admin: hasil (angka & rincian),
 * insight otomatis, serta rekomendasi perbaikan dan pengembangan.
 *
 * Insight dan rekomendasi disusun dari aturan sederhana atas data situs sendiri,
 * bukan dari tolok ukur industri, sehingga selalu dibandingkan dengan periode sebelumnya.
 */
final class LaporanPeriode
{
    public const PILIHAN = [
        'bulan_lalu' => 'Bulan lalu',
        'bulan_ini' => 'Bulan ini (sampai hari ini)',
        'kuartal_lalu' => 'Kuartal lalu',
        'tahun_ini' => 'Tahun ini (sampai hari ini)',
        '30' => '30 hari terakhir',
        '90' => '90 hari terakhir',
        'kustom' => 'Pilih tanggal',
    ];

    /** Zona waktu cabang (WIB) untuk analisis hari & jam masuk lead. */
    private const ZONA = WaktuLokal::ZONA;

    /** Minimal lead agar konversi sebuah kelompok layak dibandingkan. */
    private const MINIMAL_LEAD = 3;

    /**
     * Pembanding di bawah angka ini terlalu kecil untuk dijadikan persentase (mis. "naik 851.100%").
     */
    private const PEMBANDING_MINIMAL = 20;

    /**
     * Trafik dianggap "banyak tapi tidak bertindak" bila klik WA + form per 1.000 pengunjung di bawah ini.
     */
    private const TINDAKAN_PER_SERIBU_MINIMAL = 5;

    private const PENGUNJUNG_MINIMAL_UNTUK_KUALITAS = 500;

    private const HARI = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    private const BLOK_JAM = [
        [0, 6, '00.00–06.00'],
        [6, 9, '06.00–09.00'],
        [9, 12, '09.00–12.00'],
        [12, 15, '12.00–15.00'],
        [15, 18, '15.00–18.00'],
        [18, 21, '18.00–21.00'],
        [21, 24, '21.00–24.00'],
    ];

    /**
     * Ubah pilihan form (preset atau tanggal kustom) menjadi rentang periode.
     *
     * @param  array{periode?: string|null, mulai?: string|null, selesai?: string|null}  $pilihan
     */
    public static function periode(array $pilihan): PeriodeDashboard
    {
        $hariIni = WaktuLokal::hariIni();

        [$mulai, $selesai] = match ($pilihan['periode'] ?? 'bulan_lalu') {
            'bulan_ini' => [$hariIni->copy()->startOfMonth(), $hariIni],
            'kuartal_lalu' => [$hariIni->copy()->subQuarterNoOverflow()->startOfQuarter(), $hariIni->copy()->subQuarterNoOverflow()->endOfQuarter()],
            'tahun_ini' => [$hariIni->copy()->startOfYear(), $hariIni],
            '30', '90' => [$hariIni->copy()->subDays((int) $pilihan['periode'] - 1), $hariIni],
            'kustom' => [
                filled($pilihan['mulai'] ?? null) ? Carbon::parse($pilihan['mulai']) : $hariIni->copy()->startOfMonth(),
                filled($pilihan['selesai'] ?? null) ? Carbon::parse($pilihan['selesai']) : $hariIni,
            ],
            default => [$hariIni->copy()->subMonthNoOverflow()->startOfMonth(), $hariIni->copy()->subMonthNoOverflow()->endOfMonth()],
        };

        return PeriodeDashboard::dari(['periode' => 'kustom', 'mulai' => $mulai->toDateString(), 'selesai' => $selesai->toDateString()]);
    }

    /**
     * Seluruh isi laporan.
     *
     * @return array<string, mixed>
     */
    public static function susun(PeriodeDashboard $periode, ?string $catatan = null): array
    {
        $lalu = $periode->sebelumnya();
        $lead = self::lead($periode);
        $leadLalu = self::lead($lalu);
        $namaCabang = PendaftaranResource::opsiCabang();

        $data = [
            'periode' => $periode,
            'pembanding' => $lalu,
            'dibuat' => now(self::ZONA),
            'catatan' => filled($catatan) ? trim($catatan) : null,
            'kpi' => self::kpi($periode, $lalu, $lead, $leadLalu),
            'corong' => self::corong($periode, $lead),
            'status' => self::rincian($lead, 'status', Pendaftaran::STATUS),
            'perSumber' => self::rincian($lead, 'sumber', Pendaftaran::SUMBER),
            'perCabang' => self::rincian($lead, 'cabang', $namaCabang),
            'perKelas' => self::rincian($lead, 'kelas'),
            'perMinat' => self::rincian($lead, 'minat'),
            'perPeran' => self::rincian($lead, 'peran'),
            'perHari' => self::perHari($lead),
            'perJam' => self::perJam($lead),
            'tertunda' => self::tertunda(),
            'tren' => self::tren($periode, $lead),
            'kualitasTrafik' => self::kualitasTrafik($periode),
            'halamanTeratas' => self::halamanTeratas($periode),
            'klikWaPerCabang' => self::klikWaPerCabang($periode),
            'artikel' => self::artikel($periode),
            'promo' => self::promo(),
            'kesehatan' => self::kesehatan(),
        ];

        $data['insight'] = self::insight($data);
        $data['perbaikan'] = self::urutkanPrioritas(self::perbaikan($data));
        $data['pengembangan'] = self::urutkanPrioritas(self::pengembangan($data));
        $data['ringkasan'] = self::ringkasan($data);

        return $data;
    }

    /**
     * @return Collection<int, Pendaftaran>
     */
    private static function lead(PeriodeDashboard $periode): Collection
    {
        return Pendaftaran::query()
            ->whereBetween('created_at', $periode->rentangWaktu())
            ->get(['id', 'sumber', 'cabang', 'kelas', 'minat', 'peran', 'status', 'created_at']);
    }

    /**
     * Angka utama beserta perubahan dibanding periode sebelumnya.
     *
     * @param  Collection<int, Pendaftaran>  $lead
     * @param  Collection<int, Pendaftaran>  $leadLalu
     * @return array<string, array{nama: string, nilai: float|int, lalu: float|int, perubahan: ?float, format: string, keterangan: string}>
     */
    private static function kpi(PeriodeDashboard $periode, PeriodeDashboard $lalu, Collection $lead, Collection $leadLalu): array
    {
        $pengunjung = StatistikPengunjung::rentang($periode->mulai, $periode->selesai);
        $pengunjungLalu = StatistikPengunjung::rentang($lalu->mulai, $lalu->selesai);
        $unik = $pengunjung->sum('unik');
        $unikLalu = $pengunjungLalu->sum('unik');

        $persen = fn (int|float $bagian, int|float $total): float => $total > 0 ? round($bagian / $total * 100, 1) : 0.0;
        $klikWa = fn (PeriodeDashboard $p): int => KlikWhatsapp::query()->whereBetween('tanggal', $p->rentangTanggal())->count();
        $daftar = fn (Collection $c): int => $c->where('status', 'daftar')->count();
        $form = fn (Collection $c): int => $c->where('sumber', 'form')->count();

        $baris = [
            'pengunjung' => ['Pengunjung website', $unik, $unikLalu, 'angka', 'Pengunjung unik per hari, dijumlahkan'],
            'tayangan' => ['Tayangan halaman', $pengunjung->sum('tayangan'), $pengunjungLalu->sum('tayangan'), 'angka', 'Total halaman yang dibuka'],
            'lead' => ['Lead masuk', $lead->count(), $leadLalu->count(), 'angka', 'Semua sumber: form, WA, IG, datang'],
            'daftar' => ['Mendaftar program', $daftar($lead), $daftar($leadLalu), 'angka', 'Lead periode ini yang statusnya mendaftar'],
            'closing' => ['Tingkat closing', $persen($daftar($lead), $lead->count()), $persen($daftar($leadLalu), $leadLalu->count()), 'persen', 'Mendaftar ÷ lead masuk'],
            'konversiForm' => ['Konversi form website', $persen($form($lead), $unik), $persen($form($leadLalu), $unikLalu), 'persen', 'Lead dari form ÷ pengunjung'],
            'klikWa' => ['Klik WhatsApp', $klikWa($periode), $klikWa($lalu), 'angka', 'Klik tombol WA di website'],
            'trial' => ['Ikut trial class', $lead->whereIn('status', ['trial', 'daftar'])->count(), $leadLalu->whereIn('status', ['trial', 'daftar'])->count(), 'angka', 'Lead yang ikut trial (termasuk yang sudah daftar)'],
        ];

        return collect($baris)->map(fn (array $b): array => [
            'nama' => $b[0],
            'nilai' => $b[1],
            'lalu' => $b[2],
            'perubahan' => PeriodeDashboard::perubahan($b[1], $b[2]),
            'pembandingKecil' => $b[3] === 'angka' && $b[2] > 0 && $b[2] < self::PEMBANDING_MINIMAL,
            'format' => $b[3],
            'keterangan' => $b[4],
        ])->all();
    }

    /**
     * @param  Collection<int, Pendaftaran>  $lead
     * @return list<array{tahap: string, jumlah: int, persenAwal: float, persenTahapSebelumnya: ?float}>
     */
    private static function corong(PeriodeDashboard $periode, Collection $lead): array
    {
        $tahap = [
            'Pengunjung website' => StatistikPengunjung::rentang($periode->mulai, $periode->selesai)->sum('unik'),
            'Lead masuk' => $lead->count(),
            'Sudah dihubungi' => $lead->whereIn('status', ['dihubungi', 'trial', 'daftar'])->count(),
            'Ikut trial class' => $lead->whereIn('status', ['trial', 'daftar'])->count(),
            'Mendaftar program' => $lead->where('status', 'daftar')->count(),
        ];

        $hasil = [];
        $sebelumnya = null;

        foreach ($tahap as $nama => $jumlah) {
            $hasil[] = [
                'tahap' => $nama,
                'jumlah' => (int) $jumlah,
                'persenAwal' => $lead->count() > 0 && $nama !== 'Pengunjung website' ? round($jumlah / $lead->count() * 100, 1) : 0.0,
                'persenTahapSebelumnya' => $sebelumnya !== null && $sebelumnya > 0 && $nama !== 'Lead masuk' ? round($jumlah / $sebelumnya * 100, 1) : null,
            ];
            $sebelumnya = $jumlah;
        }

        return $hasil;
    }

    /**
     * Jumlah, porsi, dan konversi ke "mendaftar" per nilai kolom.
     *
     * @param  Collection<int, Pendaftaran>  $lead
     * @param  array<string, string>  $label
     * @return list<array{kode: string, nama: string, jumlah: int, persen: float, daftar: int, konversi: float}>
     */
    private static function rincian(Collection $lead, string $kolom, array $label = []): array
    {
        $total = max(1, $lead->count());
        $urutan = array_keys($label);

        return $lead
            ->groupBy(fn (Pendaftaran $p): string => (string) $p->{$kolom})
            ->map(fn (Collection $kelompok, string $kode): array => [
                'kode' => $kode,
                'nama' => $label[$kode] ?? ($kode === '' ? 'Tidak diisi' : $kode),
                'jumlah' => $kelompok->count(),
                'persen' => round($kelompok->count() / $total * 100, 1),
                'daftar' => $kelompok->where('status', 'daftar')->count(),
                'konversi' => round($kelompok->where('status', 'daftar')->count() / $kelompok->count() * 100, 1),
            ])
            ->sortBy(fn (array $baris): int|float => $kolom === 'status' ? (array_search($baris['kode'], $urutan, true) ?: 0) : -$baris['jumlah'])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Pendaftaran>  $lead
     * @return array<string, int>
     */
    private static function perHari(Collection $lead): array
    {
        $jumlah = $lead->countBy(fn (Pendaftaran $p): int => $p->created_at->copy()->setTimezone(self::ZONA)->dayOfWeekIso);

        return collect(self::HARI)->mapWithKeys(fn (string $nama, int $nomor): array => [$nama => (int) ($jumlah[$nomor] ?? 0)])->all();
    }

    /**
     * @param  Collection<int, Pendaftaran>  $lead
     * @return array<string, int>
     */
    private static function perJam(Collection $lead): array
    {
        $jam = $lead->map(fn (Pendaftaran $p): int => $p->created_at->copy()->setTimezone(self::ZONA)->hour);

        return collect(self::BLOK_JAM)->mapWithKeys(fn (array $blok): array => [
            $blok[2] => $jam->filter(fn (int $j): bool => $j >= $blok[0] && $j < $blok[1])->count(),
        ])->all();
    }

    /**
     * Lead berstatus "baru" yang sudah lebih dari 24 jam (semua periode).
     *
     * @return array{jumlah: int, tertua: ?Carbon}
     */
    private static function tertunda(): array
    {
        $query = Pendaftaran::query()->where('status', 'baru')->where('created_at', '<', now()->subDay());
        $tertua = (clone $query)->min('created_at');

        return ['jumlah' => $query->count(), 'tertua' => $tertua ? Carbon::parse($tertua) : null];
    }

    /**
     * Tren pengunjung & lead: harian (≤ 14 hari), mingguan (≤ 92 hari), atau bulanan.
     *
     * @param  Collection<int, Pendaftaran>  $lead
     * @return array{satuan: string, data: list<array{label: string, pengunjung: int, lead: int}>}
     */
    private static function tren(PeriodeDashboard $periode, Collection $lead): array
    {
        $hari = $periode->jumlahHari();
        $satuan = $hari <= 14 ? 'hari' : ($hari <= 92 ? 'minggu' : 'bulan');

        $kunci = fn (Carbon $tanggal): string => match ($satuan) {
            'hari' => $tanggal->toDateString(),
            'minggu' => $periode->mulai->copy()->addWeeks(intdiv((int) $periode->mulai->diffInDays($tanggal), 7))->toDateString(),
            default => $tanggal->format('Y-m'),
        };

        $label = fn (string $k): string => match ($satuan) {
            'hari' => Carbon::parse($k)->translatedFormat('d M'),
            'minggu' => Carbon::parse($k)->translatedFormat('d M'),
            default => Carbon::parse($k.'-01')->translatedFormat('M Y'),
        };

        $wadah = [];
        foreach (StatistikPengunjung::rentang($periode->mulai, $periode->selesai) as $tanggal => $nilai) {
            $k = $kunci(Carbon::parse($tanggal));
            $wadah[$k] ??= ['pengunjung' => 0, 'lead' => 0];
            $wadah[$k]['pengunjung'] += $nilai['unik'];
        }

        foreach ($lead as $p) {
            $k = $kunci(WaktuLokal::tanggal($p->created_at));
            if (isset($wadah[$k])) {
                $wadah[$k]['lead']++;
            }
        }

        return [
            'satuan' => $satuan,
            'data' => collect($wadah)->map(fn (array $nilai, string $k): array => ['label' => $label($k), ...$nilai])->values()->all(),
        ];
    }

    /**
     * @param  Collection<string, int>  $jumlah
     * @return list<array{nama: string, jumlah: int, persen: float}>
     */
    private static function denganPersen(Collection $jumlah): array
    {
        $total = max(1, $jumlah->sum());

        return $jumlah->map(fn (int $n, string $nama): array => ['nama' => $nama, 'jumlah' => $n, 'persen' => round($n / $total * 100, 1)])->values()->all();
    }

    /**
     * @return list<array{path: string, tayangan: int, unik: int}>
     */
    /**
     * Pengunjung per sumber, porsi yang hanya membuka 1 halaman, dan klik WhatsApp dari sumber itu.
     *
     * @return list<array{nama: string, pengunjung: int, persen: float, satuHalaman: float, klikWa: int, klikPerSeribu: float}>
     */
    private static function kualitasTrafik(PeriodeDashboard $periode): array
    {
        $lainnya = 'Langsung / lainnya';
        $perOrang = Kunjungan::query()
            ->whereBetween('tanggal', $periode->rentangTanggal())
            ->selectRaw('sumber, tanggal, pengunjung, COUNT(*) as halaman')
            ->groupBy('sumber', 'tanggal', 'pengunjung');

        $baris = DB::query()->fromSub($perOrang, 'per_orang')
            ->selectRaw("COALESCE(sumber, '{$lainnya}') as asal, COUNT(*) as pengunjung, SUM(CASE WHEN halaman = 1 THEN 1 ELSE 0 END) as satu_halaman")
            ->groupBy('asal')
            ->orderByDesc('pengunjung')
            ->limit(8)
            ->get();

        $klikWa = KlikWhatsapp::query()
            ->whereBetween('tanggal', $periode->rentangTanggal())
            ->selectRaw("COALESCE(sumber, '{$lainnya}') as asal, COUNT(*) as jumlah")
            ->groupBy('asal')
            ->pluck('jumlah', 'asal');

        $total = max(1, DB::query()->fromSub(clone $perOrang, 'semua')->count());

        return $baris->map(fn ($b): array => [
            'nama' => (string) $b->asal,
            'pengunjung' => (int) $b->pengunjung,
            'persen' => round($b->pengunjung / $total * 100, 1),
            'satuHalaman' => round($b->satu_halaman / max(1, $b->pengunjung) * 100, 1),
            'klikWa' => (int) ($klikWa[$b->asal] ?? 0),
            'klikPerSeribu' => round(($klikWa[$b->asal] ?? 0) / max(1, $b->pengunjung) * 1000, 1),
        ])->all();
    }

    /**
     * Pengunjung banyak, tetapi klik WA + form sangat sedikit.
     *
     * @param  array<string, mixed>  $d
     * @return array{pengunjung: int, klikWa: int, form: int, perSeribu: float, sumber: ?array<string, mixed>}|null
     */
    private static function trafikTanpaTindakan(array $d): ?array
    {
        $pengunjung = (int) $d['kpi']['pengunjung']['nilai'];
        $form = collect($d['perSumber'])->firstWhere('kode', 'form')['jumlah'] ?? 0;
        $klikWa = (int) $d['kpi']['klikWa']['nilai'];
        $perSeribu = round(($klikWa + $form) / max(1, $pengunjung) * 1000, 1);

        if ($pengunjung < self::PENGUNJUNG_MINIMAL_UNTUK_KUALITAS || $perSeribu >= self::TINDAKAN_PER_SERIBU_MINIMAL) {
            return null;
        }

        return ['pengunjung' => $pengunjung, 'klikWa' => $klikWa, 'form' => $form, 'perSeribu' => $perSeribu, 'sumber' => $d['kualitasTrafik'][0] ?? null];
    }

    private static function halamanTeratas(PeriodeDashboard $periode): array
    {
        return Kunjungan::query()
            ->whereBetween('tanggal', $periode->rentangTanggal())
            ->selectRaw('path, COUNT(*) as tayangan, COUNT(DISTINCT pengunjung) as unik')
            ->groupBy('path')
            ->orderByDesc('tayangan')
            ->limit(8)
            ->get()
            ->map(fn (Kunjungan $baris): array => ['path' => (string) $baris->path, 'tayangan' => (int) $baris->tayangan, 'unik' => (int) $baris->unik])
            ->all();
    }

    /**
     * @return list<array{cabang: string, klik: int, orang: int}>
     */
    private static function klikWaPerCabang(PeriodeDashboard $periode): array
    {
        return KlikWhatsapp::query()
            ->whereBetween('tanggal', $periode->rentangTanggal())
            ->selectRaw("COALESCE(cabang, 'Tidak diketahui') as nama, COUNT(*) as klik, COUNT(DISTINCT pengunjung) as orang")
            ->groupBy('nama')
            ->orderByDesc('klik')
            ->get()
            ->map(fn (KlikWhatsapp $baris): array => ['cabang' => (string) $baris->nama, 'klik' => (int) $baris->klik, 'orang' => (int) $baris->orang])
            ->all();
    }

    /**
     * @return array{terbitPeriode: int, hariSejakTerakhir: ?int, teratas: list<array{judul: string, tayangan: int}>}
     */
    private static function artikel(PeriodeDashboard $periode): array
    {
        $terakhir = Artikel::query()->terbit()->max('terbit_pada');
        $tayangan = Kunjungan::query()
            ->whereBetween('tanggal', $periode->rentangTanggal())
            ->whereNotNull('artikel_id')
            ->selectRaw('artikel_id, COUNT(*) as tayangan')
            ->groupBy('artikel_id')
            ->orderByDesc('tayangan')
            ->limit(5)
            ->pluck('tayangan', 'artikel_id');
        $judul = Artikel::query()->whereKey($tayangan->keys())->pluck('judul', 'id');

        return [
            'terbitPeriode' => Artikel::query()->terbit()->whereBetween('terbit_pada', $periode->rentangWaktu())->count(),
            'hariSejakTerakhir' => $terakhir ? (int) now()->diffInDays($terakhir, true) : null,
            'teratas' => $tayangan->map(fn ($n, $id): array => ['judul' => (string) ($judul[$id] ?? 'Artikel terhapus'), 'tayangan' => (int) $n])->values()->all(),
        ];
    }

    /**
     * Angka promo bersifat kumulatif sejak promo dibuat.
     *
     * @return list<array{nama: string, status: string, tampil: int, klik: int, ctr: ?float}>
     */
    private static function promo(): array
    {
        return Promo::query()->orderByDesc('jumlah_tampil')->limit(5)->get()
            ->map(fn (Promo $promo): array => [
                'nama' => (string) $promo->nama_internal,
                'status' => $promo->status(),
                'tampil' => (int) $promo->jumlah_tampil,
                'klik' => (int) $promo->jumlah_klik,
                'ctr' => $promo->ctr(),
            ])->all();
    }

    /**
     * @return array{artikelTerbit: int, rataSkor: ?int, testimoniTanpaKutipan: int, dataKelulusanKosong: int}
     */
    private static function kesehatan(): array
    {
        $terbit = Artikel::query()->terbit()->count();

        return [
            'artikelTerbit' => $terbit,
            'rataSkor' => $terbit ? (int) round((float) Artikel::query()->terbit()->avg('skor_eeat')) : null,
            'testimoniTanpaKutipan' => Testimoni::query()->aktif()->whereNull('kutipan')->count(),
            'dataKelulusanKosong' => collect(Pengaturan::ambil('kelulusan.statistik', []))->filter(fn ($s): bool => blank($s['nilai'] ?? null))->count(),
        ];
    }

    /**
     * Temuan dari data. jenis: positif | perhatian | info.
     *
     * @param  array<string, mixed>  $d
     * @return list<array{jenis: string, judul: string, isi: string}>
     */
    private static function insight(array $d): array
    {
        $hasil = [];
        $kpi = $d['kpi'];
        $jumlahLead = $kpi['lead']['nilai'];

        $tanpaTindakan = self::trafikTanpaTindakan($d);

        $hasil[] = self::tentangPerubahan('Lead masuk', $kpi['lead']);
        $pengunjung = self::tentangPerubahan('Pengunjung website', $kpi['pengunjung']);
        // Kenaikan pengunjung tanpa klik WA atau form bukan kabar baik.
        $hasil[] = $pengunjung && $tanpaTindakan && $pengunjung['jenis'] === 'positif' ? [...$pengunjung, 'jenis' => 'info'] : $pengunjung;

        if ($tanpaTindakan) {
            $sumber = $tanpaTindakan['sumber'];
            $hasil[] = ['jenis' => 'perhatian', 'judul' => 'Pengunjung banyak, hampir tidak ada yang bertindak', 'isi' => self::angka($tanpaTindakan['pengunjung'])." pengunjung, hanya {$tanpaTindakan['klikWa']} klik WhatsApp dan {$tanpaTindakan['form']} form trial class (".self::desimal($tanpaTindakan['perSeribu']).' per 1.000 pengunjung).'
                .($sumber ? " Sumber terbesar {$sumber['nama']} (".self::persen($sumber['persen']).'); '.self::persen($sumber['satuHalaman']).' pengunjungnya hanya membuka 1 halaman.' : '')];
        }

        if ($jumlahLead === 0) {
            $hasil[] = ['jenis' => 'perhatian', 'judul' => 'Belum ada lead di periode ini', 'isi' => 'Tidak ada lead tercatat. Pastikan lead dari WhatsApp, Instagram, dan yang datang langsung juga dicatat manual di menu Pendaftar.'];

            return array_values(array_filter($hasil));
        }

        $cukupLead = $jumlahLead >= self::MINIMAL_LEAD;

        $sumber = $d['perSumber'][0] ?? null;
        if ($sumber && $cukupLead) {
            $hasil[] = ['jenis' => 'info', 'judul' => "Sumber lead terbesar: {$sumber['nama']}", 'isi' => "{$sumber['nama']} menyumbang {$sumber['jumlah']} lead (".self::persen($sumber['persen']).' dari semua lead).'];
        }

        $terbaik = self::konversiTertinggi($d['perSumber']);
        if ($terbaik && $terbaik['daftar'] > 0) {
            $hasil[] = ['jenis' => 'positif', 'judul' => "Sumber paling efektif: {$terbaik['nama']}", 'isi' => "Tingkat closing {$terbaik['nama']} ".self::persen($terbaik['konversi'])." ({$terbaik['daftar']} dari {$terbaik['jumlah']} lead mendaftar)."];
        }

        $cabang = $d['perCabang'][0] ?? null;
        if ($cabang && count($d['perCabang']) > 1) {
            $hasil[] = ['jenis' => 'info', 'judul' => "Cabang dengan lead terbanyak: {$cabang['nama']}", 'isi' => "{$cabang['jumlah']} lead (".self::persen($cabang['persen']).'). Rincian per cabang ada di bagian Hasil.'];
        }

        $hambatan = self::hambatanCorong($d['corong']);
        if ($hambatan) {
            $hasil[] = ['jenis' => 'perhatian', 'judul' => "Penurunan terbesar: {$hambatan['dari']} → {$hambatan['ke']}", 'isi' => 'Hanya '.self::persen($hambatan['persen'])." lead yang lanjut dari tahap \"{$hambatan['dari']}\" ke \"{$hambatan['ke']}\". Tahap ini paling layak diperbaiki lebih dulu."];
        }

        if ($d['tertunda']['jumlah'] > 0) {
            $hasil[] = ['jenis' => 'perhatian', 'judul' => "{$d['tertunda']['jumlah']} lead belum dihubungi lebih dari 24 jam", 'isi' => 'Lead yang lama tidak dihubungi cenderung dingin. Status juga perlu diperbarui agar corong konversi akurat.'];
        }

        $baru = collect($d['status'])->firstWhere('kode', 'baru');
        if ($baru && $baru['persen'] >= 50) {
            $hasil[] = ['jenis' => 'perhatian', 'judul' => 'Status lead banyak yang belum diperbarui', 'isi' => self::persen($baru['persen']).' lead periode ini masih berstatus "Baru", sehingga angka trial dan closing kemungkinan lebih rendah dari kenyataan.'];
        }

        $mudaPersen = collect($d['perKelas'])->whereIn('kode', ['X', 'XI'])->sum('persen');
        if ($cukupLead) {
            $hasil[] = ['jenis' => 'info', 'judul' => 'Profil kelas calon siswa', 'isi' => 'Kelas X–XI: '.self::persen($mudaPersen).'; kelas XII & alumni: '.self::persen(collect($d['perKelas'])->whereIn('kode', ['XII', 'Alumni'])->sum('persen')).'.'];
        }

        $ragu = collect($d['perMinat'])->firstWhere('kode', 'Belum yakin');
        if ($cukupLead && $ragu && $ragu['persen'] >= 20) {
            $hasil[] = ['jenis' => 'info', 'judul' => 'Banyak calon siswa belum yakin jurusan', 'isi' => self::persen($ragu['persen']).' lead memilih minat "Belum yakin". Ini peluang untuk konten dan konsultasi pengenalan jurusan.'];
        }

        $ortu = collect($d['perPeran'])->firstWhere('kode', 'Orang tua');
        if ($cukupLead && $ortu && $ortu['persen'] >= 30) {
            $hasil[] = ['jenis' => 'info', 'judul' => 'Orang tua ikut aktif mendaftarkan', 'isi' => self::persen($ortu['persen']).' lead diisi oleh orang tua.'];
        }

        if ($cukupLead) {
            $hariRamai = collect($d['perHari'])->sortDesc()->keys()->first();
            $jamRamai = collect($d['perJam'])->sortDesc()->keys()->first();
            $hasil[] = ['jenis' => 'info', 'judul' => 'Waktu lead paling ramai', 'isi' => "Hari {$hariRamai}, pukul {$jamRamai} WIB."];
        }

        $hasil[] = self::tentangPerubahan('Konversi form website', $kpi['konversiForm']);

        if ($d['artikel']['terbitPeriode'] === 0) {
            $hasil[] = ['jenis' => 'perhatian', 'judul' => 'Tidak ada artikel baru di periode ini', 'isi' => $d['artikel']['hariSejakTerakhir'] === null ? 'Belum ada artikel yang terbit.' : "Artikel terakhir terbit {$d['artikel']['hariSejakTerakhir']} hari lalu."];
        }

        return array_values(array_filter($hasil));
    }

    /**
     * @param  array<string, mixed>  $d
     * @return list<array{prioritas: string, area: string, temuan: string, tindakan: string, ukuran: string}>
     */
    private static function perbaikan(array $d): array
    {
        $hasil = [];
        $kpi = $d['kpi'];

        if ($d['tertunda']['jumlah'] > 0) {
            $hasil[] = ['prioritas' => 'Tinggi', 'area' => 'Layanan lead', 'temuan' => "{$d['tertunda']['jumlah']} lead belum dihubungi > 24 jam.", 'tindakan' => 'Hubungi semua lead tertunda hari ini. Tetapkan petugas (CS) dan batas respons maksimal 1×24 jam untuk lead baru.', 'ukuran' => 'Lead "Baru" > 24 jam = 0'];
        }

        $baru = collect($d['status'])->firstWhere('kode', 'baru');
        if ($baru && $baru['persen'] >= 50) {
            $hasil[] = ['prioritas' => 'Tinggi', 'area' => 'Kualitas data', 'temuan' => self::persen($baru['persen']).' lead masih berstatus "Baru".', 'tindakan' => 'Perbarui status setiap lead setelah dihubungi, setelah trial, dan setelah mendaftar/batal.', 'ukuran' => 'Status "Baru" < 20% di akhir periode'];
        }

        $tanpaTindakan = self::trafikTanpaTindakan($d);
        if ($tanpaTindakan) {
            $sumber = $tanpaTindakan['sumber']['nama'] ?? 'sumber terbesar';
            $hasil[] = ['prioritas' => 'Tinggi', 'area' => 'Kualitas trafik', 'temuan' => self::angka($tanpaTindakan['pengunjung']).' pengunjung, hanya '.self::desimal($tanpaTindakan['perSeribu']).' klik WA + form per 1.000.', 'tindakan' => "Tinjau iklan/kanal {$sumber}: pakai tujuan Prospek atau klik ke WhatsApp (bukan Traffic), arahkan ke halaman program atau form trial class, dan matikan penempatan yang kliknya langsung pergi.", 'ukuran' => '≥ '.self::TINDAKAN_PER_SERIBU_MINIMAL.' klik WA + form per 1.000 pengunjung'];
        }

        $hambatan = self::hambatanCorong($d['corong']);
        if ($hambatan) {
            $tindakan = match ($hambatan['ke']) {
                'Sudah dihubungi' => 'Percepat respons pertama; pakai template sapaan WA yang menyebut nama dan minat jurusan calon siswa.',
                'Ikut trial class' => 'Tawarkan jadwal trial class Sabtu/Minggu terdekat secara spesifik saat follow-up, lalu kirim pengingat H-1.',
                default => 'Follow-up 1–2 hari setelah trial: kirim hasil/karya trial, rekomendasi program yang cocok, dan info promo yang sedang berjalan.',
            };
            $hasil[] = ['prioritas' => 'Tinggi', 'area' => 'Corong konversi', 'temuan' => "Tahap {$hambatan['dari']} → {$hambatan['ke']} hanya ".self::persen($hambatan['persen']).'.', 'tindakan' => $tindakan, 'ukuran' => 'Persentase tahap ini naik di periode berikutnya'];
        }

        foreach ($d['perCabang'] as $cabang) {
            if ($cabang['jumlah'] >= self::MINIMAL_LEAD && $cabang['daftar'] === 0) {
                $hasil[] = ['prioritas' => 'Sedang', 'area' => 'Cabang', 'temuan' => "{$cabang['nama']}: {$cabang['jumlah']} lead, belum ada yang mendaftar.", 'tindakan' => 'Tinjau proses follow-up dan jadwal trial di cabang ini; bandingkan dengan cabang yang closing-nya lebih tinggi.', 'ukuran' => 'Minimal 1 pendaftar dari cabang ini'];
            }
        }

        $batal = collect($d['status'])->firstWhere('kode', 'batal');
        if ($batal && $batal['persen'] >= 20) {
            $hasil[] = ['prioritas' => 'Sedang', 'area' => 'Lead tidak lanjut', 'temuan' => self::persen($batal['persen']).' lead berstatus "Tidak lanjut".', 'tindakan' => 'Tulis alasan tidak lanjut di catatan admin (biaya, jadwal, lokasi, pilih tempat lain) agar polanya terlihat.', 'ukuran' => 'Alasan tercatat untuk semua lead batal'];
        }

        foreach (['pengunjung' => 'Trafik website', 'konversiForm' => 'Konversi website', 'lead' => 'Jumlah lead'] as $kunci => $area) {
            $perubahan = $kpi[$kunci]['perubahan'];
            if ($perubahan !== null && $perubahan <= -10) {
                $hasil[] = ['prioritas' => 'Sedang', 'area' => $area, 'temuan' => $kpi[$kunci]['nama'].' turun '.self::persen(abs($perubahan)).' dari periode lalu.', 'tindakan' => match ($kunci) {
                    'pengunjung' => 'Cek sumber pengunjung yang turun; jaga jadwal posting Instagram dan iklan, serta publikasi artikel.',
                    'konversiForm' => 'Tinjau halaman yang paling banyak dibuka: pastikan tombol daftar trial class terlihat dan form mudah diisi di HP.',
                    default => 'Bandingkan per sumber lead untuk melihat kanal mana yang turun, lalu fokuskan promosi di kanal tersebut.',
                }, 'ukuran' => 'Kembali ke angka periode lalu'];
            }
        }

        if ($d['artikel']['terbitPeriode'] === 0) {
            $hasil[] = ['prioritas' => 'Sedang', 'area' => 'Konten website', 'temuan' => 'Tidak ada artikel terbit di periode ini.', 'tindakan' => 'Jadwalkan minimal 2 artikel per bulan (tips portofolio, jalur masuk, persiapan tes gambar).', 'ukuran' => '≥ 2 artikel terbit per bulan'];
        }

        if ($d['kesehatan']['testimoniTanpaKutipan'] > 0 || $d['kesehatan']['dataKelulusanKosong'] > 0) {
            $hasil[] = ['prioritas' => 'Rendah', 'area' => 'Bukti sosial', 'temuan' => "{$d['kesehatan']['testimoniTanpaKutipan']} testimoni tanpa kutipan; {$d['kesehatan']['dataKelulusanKosong']} data kelulusan kosong.", 'tindakan' => 'Lengkapi kutipan asli alumni dan angka rekap kelulusan di admin.', 'ukuran' => 'Semua testimoni & data kelulusan terisi'];
        }

        return $hasil;
    }

    /**
     * @param  array<string, mixed>  $d
     * @return list<array{prioritas: string, area: string, temuan: string, tindakan: string, ukuran: string}>
     */
    private static function pengembangan(array $d): array
    {
        $hasil = [];

        $terbaik = self::konversiTertinggi($d['perSumber']);
        if ($terbaik && $terbaik['daftar'] > 0) {
            $hasil[] = ['prioritas' => 'Tinggi', 'area' => 'Kanal promosi', 'temuan' => "{$terbaik['nama']} punya closing tertinggi (".self::persen($terbaik['konversi']).').', 'tindakan' => "Perbesar porsi waktu/anggaran promosi di {$terbaik['nama']} dan pelajari pesan yang membuat lead dari kanal ini mendaftar.", 'ukuran' => "Lead dari {$terbaik['nama']} naik"];
        }

        $cukupLead = $d['kpi']['lead']['nilai'] >= self::MINIMAL_LEAD;

        $muda = collect($d['perKelas'])->whereIn('kode', ['X', 'XI'])->sum('persen');
        $hasil[] = ! $cukupLead ? null : ($muda >= 30
            ? ['prioritas' => 'Sedang', 'area' => 'Program', 'temuan' => 'Minat kelas X–XI cukup besar ('.self::persen($muda).').', 'tindakan' => 'Dorong Program Minat Seni / Minat Arsitektur X–XI dan rawat lead ini sampai kelas XII.', 'ukuran' => 'Pendaftar kelas X–XI naik']
            : ['prioritas' => 'Sedang', 'area' => 'Program', 'temuan' => 'Lead kelas X–XI masih kecil ('.self::persen($muda).').', 'tindakan' => 'Buat konten "persiapan sejak dini" untuk kelas X–XI dan orang tuanya agar pipeline tahun depan terisi.', 'ukuran' => 'Porsi lead kelas X–XI naik']);

        $ragu = collect($d['perMinat'])->firstWhere('kode', 'Belum yakin');
        if ($cukupLead && $ragu && $ragu['persen'] >= 20) {
            $hasil[] = ['prioritas' => 'Sedang', 'area' => 'Konten edukasi', 'temuan' => self::persen($ragu['persen']).' lead belum yakin jurusan.', 'tindakan' => 'Buat seri konten pengenalan jurusan (FSRD, DKV, Arsitektur) dan tawarkan sesi konsultasi minat saat follow-up.', 'ukuran' => 'Porsi "Belum yakin" yang lanjut trial naik'];
        }

        $ortu = collect($d['perPeran'])->firstWhere('kode', 'Orang tua');
        if ($cukupLead && $ortu && $ortu['persen'] >= 30) {
            $hasil[] = ['prioritas' => 'Sedang', 'area' => 'Segmen orang tua', 'temuan' => self::persen($ortu['persen']).' lead diisi orang tua.', 'tindakan' => 'Siapkan konten & materi follow-up versi orang tua: rekam jejak, keamanan, jadwal, dan perkembangan anak.', 'ukuran' => 'Closing lead orang tua naik'];
        }

        if ($cukupLead) {
            $hariRamai = collect($d['perHari'])->sortDesc()->keys()->first();
            $jamRamai = collect($d['perJam'])->sortDesc()->keys()->first();
            $hasil[] = ['prioritas' => 'Rendah', 'area' => 'Jadwal CS & iklan', 'temuan' => "Lead paling ramai hari {$hariRamai}, pukul {$jamRamai} WIB.", 'tindakan' => 'Pastikan CS siaga di jam ramai dan jadwalkan posting/iklan sedikit sebelum jam tersebut.', 'ukuran' => 'Waktu respons di jam ramai lebih cepat'];
        }

        $halaman = $d['halamanTeratas'][0] ?? null;
        if ($halaman) {
            $hasil[] = ['prioritas' => 'Rendah', 'area' => 'Website', 'temuan' => 'Halaman paling banyak dibuka: '.($halaman['path'] === '/' ? 'Beranda' : $halaman['path'])." ({$halaman['tayangan']} tayangan).", 'tindakan' => 'Pasang ajakan trial class dan tombol WA yang jelas di halaman ini; uji satu perubahan judul/CTA per periode.', 'ukuran' => 'Konversi form naik'];
        }

        $hasil[] = ['prioritas' => 'Sedang', 'area' => 'Sistem laporan', 'temuan' => 'Program yang diambil, nilai pembayaran, dan alasan tidak lanjut belum tercatat sebagai data.', 'tindakan' => 'Tambahkan kolom tersebut di data pendaftar agar laporan berikutnya bisa memuat pendapatan per program dan alasan batal.', 'ukuran' => 'Laporan memuat pendapatan & alasan batal'];

        return array_values(array_filter($hasil));
    }

    /**
     * Poin ringkasan eksekutif (maks. 4).
     *
     * @param  array<string, mixed>  $d
     * @return list<string>
     */
    private static function ringkasan(array $d): array
    {
        $kpi = $d['kpi'];
        $poin = [
            "{$kpi['lead']['nilai']} lead masuk, {$kpi['daftar']['nilai']} mendaftar program (closing ".self::persen($kpi['closing']['nilai']).').',
            self::angka($kpi['pengunjung']['nilai']).' pengunjung website dengan '.self::angka($kpi['klikWa']['nilai']).' klik WhatsApp.',
        ];

        $positif = collect($d['insight'])->firstWhere('jenis', 'positif');
        if ($positif) {
            $poin[] = $positif['judul'].'.';
        }

        $prioritas = $d['perbaikan'][0] ?? null;
        if ($prioritas) {
            $poin[] = 'Prioritas perbaikan: '.lcfirst($prioritas['tindakan']);
        }

        return $poin;
    }

    /**
     * @param  array{nama: string, nilai: float|int, lalu: float|int, perubahan: ?float, format: string}  $kpi
     * @return array{jenis: string, judul: string, isi: string}|null
     */
    private static function tentangPerubahan(string $nama, array $kpi): ?array
    {
        $nilai = fn (float|int $n): string => $kpi['format'] === 'persen' ? self::persen($n) : self::angka($n);

        if ($kpi['perubahan'] === null) {
            return ['jenis' => 'positif', 'judul' => "{$nama}: mulai tercatat", 'isi' => "{$nilai($kpi['nilai'])} di periode ini; periode sebelumnya belum ada data."];
        }

        if ($kpi['nilai'] == 0 && $kpi['lalu'] == 0) {
            return null;
        }

        $naik = $kpi['perubahan'] >= 0;

        if (($kpi['pembandingKecil'] ?? false) && $kpi['perubahan'] != 0) {
            return [
                'jenis' => $naik ? 'positif' : 'perhatian',
                'judul' => "{$nama} ".($naik ? 'naik' : 'turun')." dari {$nilai($kpi['lalu'])} menjadi {$nilai($kpi['nilai'])}",
                'isi' => 'Periode sebelumnya terlalu kecil untuk dibandingkan dalam persen.',
            ];
        }

        return [
            'jenis' => $kpi['perubahan'] == 0 ? 'info' : ($naik ? 'positif' : 'perhatian'),
            'judul' => $nama.' '.($kpi['perubahan'] == 0 ? 'stabil' : ($naik ? 'naik ' : 'turun ').self::persen(abs($kpi['perubahan']))),
            'isi' => "{$nilai($kpi['nilai'])} di periode ini, dibanding {$nilai($kpi['lalu'])} di periode sebelumnya.",
        ];
    }

    /**
     * @param  list<array{nama: string, jumlah: int, daftar: int, konversi: float}>  $rincian
     * @return array{nama: string, jumlah: int, daftar: int, konversi: float}|null
     */
    private static function konversiTertinggi(array $rincian): ?array
    {
        return collect($rincian)->where('jumlah', '>=', self::MINIMAL_LEAD)->sortByDesc('konversi')->first();
    }

    /**
     * Tahap corong (setelah lead masuk) dengan persentase lanjut terendah.
     *
     * @param  list<array{tahap: string, jumlah: int, persenTahapSebelumnya: ?float}>  $corong
     * @return array{dari: string, ke: string, persen: float}|null
     */
    private static function hambatanCorong(array $corong): ?array
    {
        if (($corong[1]['jumlah'] ?? 0) < self::MINIMAL_LEAD) {
            return null;
        }

        $terendah = null;
        for ($i = 2; $i < count($corong); $i++) {
            $persen = $corong[$i]['persenTahapSebelumnya'];
            if ($persen !== null && ($terendah === null || $persen < $terendah['persen'])) {
                $terendah = ['dari' => $corong[$i - 1]['tahap'], 'ke' => $corong[$i]['tahap'], 'persen' => $persen];
            }
        }

        return $terendah;
    }

    /**
     * @param  list<array{prioritas: string}>  $rekomendasi
     * @return list<array{prioritas: string}>
     */
    private static function urutkanPrioritas(array $rekomendasi): array
    {
        $bobot = ['Tinggi' => 0, 'Sedang' => 1, 'Rendah' => 2];

        return collect($rekomendasi)->sortBy(fn (array $r): int => $bobot[$r['prioritas']])->values()->all();
    }

    public static function angka(float|int $nilai): string
    {
        return number_format($nilai, 0, ',', '.');
    }

    public static function desimal(float|int $nilai): string
    {
        return number_format($nilai, 1, ',', '.');
    }

    public static function persen(float|int $nilai): string
    {
        return number_format($nilai, 1, ',', '.').'%';
    }
}
