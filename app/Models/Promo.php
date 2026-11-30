<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use App\Support\GambarResponsif;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Table('promo')]
#[Fillable([
    'nama_internal', 'label', 'judul', 'deskripsi', 'gambar', 'berkas',
    'tombol_teks', 'tujuan', 'tujuan_url', 'mulai_pada', 'selesai_pada', 'hitung_mundur',
    'halaman', 'pemicu', 'tunda_detik', 'scroll_persen', 'frekuensi', 'frekuensi_hari', 'aktif', 'urutan',
])]
class Promo extends Model
{
    use Berurutan;

    /** Halaman yang bisa dipilih sebagai tempat pop-up (nama route). */
    public const HALAMAN = [
        'beranda' => 'Beranda',
        'program' => 'Program',
        'jalur-masuk' => 'Jalur Masuk',
        'galeri' => 'Galeri',
        'testimoni' => 'Testimoni',
        'artikel.*' => 'Artikel (daftar & isi)',
        'kontak' => 'Kontak',
    ];

    public const PEMICU = [
        'langsung' => 'Langsung saat halaman dibuka',
        'tunda' => 'Setelah beberapa detik',
        'scroll' => 'Setelah menggulir halaman',
        'keluar' => 'Saat pengunjung akan meninggalkan halaman (desktop)',
    ];

    public const FREKUENSI = [
        'sesi' => 'Sekali per kunjungan (sesi browser)',
        'hari' => 'Sekali setiap beberapa hari',
        'sekali' => 'Hanya sekali per pengunjung',
        'selalu' => 'Setiap halaman dibuka',
    ];

    public const TUJUAN = [
        'daftar' => 'Form daftar trial class',
        'whatsapp' => 'Chat WhatsApp admin',
        'program' => 'Halaman Program',
        'url' => 'Tautan lain',
    ];

    protected static function booted(): void
    {
        static::saving(function (Promo $promo) {
            if ($promo->berkas && $promo->isDirty('berkas')) {
                $promo->gambar = GambarResponsif::buat($promo->berkas, 'promo');
            }
        });
    }

    /**
     * Promo aktif yang sedang dalam masa tayang.
     */
    #[Scope]
    protected function tayang(Builder $query): void
    {
        $query->where('aktif', true)
            ->where(fn (Builder $q) => $q->whereNull('mulai_pada')->orWhere('mulai_pada', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('selesai_pada')->orWhere('selesai_pada', '>', now()));
    }

    /**
     * Promo pertama (sesuai urutan) yang tayang di route ini.
     */
    public static function untukHalaman(?string $routeName): ?self
    {
        if (! $routeName) {
            return null;
        }

        return static::query()->tayang()->terurut()->get()
            ->first(fn (Promo $promo) => $promo->tampilDi($routeName));
    }

    public function tampilDi(string $routeName): bool
    {
        $halaman = $this->halaman ?: array_keys(self::HALAMAN);

        return collect($halaman)->contains(fn (string $pola) => str($routeName)->is($pola));
    }

    public function status(): string
    {
        return match (true) {
            ! $this->aktif => 'Nonaktif',
            $this->mulai_pada?->isFuture() => 'Terjadwal',
            $this->selesai_pada?->isPast() => 'Berakhir',
            default => 'Tayang',
        };
    }

    public function urlTujuan(): string
    {
        return match ($this->tujuan) {
            'whatsapp' => 'https://wa.me/'.(Cabang::query()->where('kode', Pengaturan::ambil('cabang_online'))->value('wa') ?? Cabang::query()->terurut()->value('wa'))
                .'?text='.rawurlencode("Halo Admin Villa Merah, saya tertarik dengan promo \"{$this->judul}\". Boleh minta info lengkapnya?"),
            'program' => route('program'),
            'url' => (string) $this->tujuan_url,
            default => route('kontak').'#daftar',
        };
    }

    /**
     * Rasio klik terhadap tampil (CTR) dalam persen.
     */
    public function ctr(): ?float
    {
        return $this->jumlah_tampil > 0 ? round($this->jumlah_klik / $this->jumlah_tampil * 100, 1) : null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mulai_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'hitung_mundur' => 'boolean',
            'halaman' => 'array',
            'aktif' => 'boolean',
        ];
    }
}
