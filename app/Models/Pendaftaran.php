<?php

namespace App\Models;

use App\Jobs\KirimPendaftaranKeMeta;
use App\Support\Integrasi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('pendaftaran')]
#[Fillable(['sumber', 'kode_wa', 'izin_pemasaran', 'nama', 'whatsapp', 'email', 'peran', 'kelas', 'minat', 'cabang', 'catatan', 'status', 'catatan_admin', 'akses_lms_dikirim_pada'])]
class Pendaftaran extends Model
{
    public const PERAN = ['Siswa', 'Orang tua'];

    public const KELAS = ['X', 'XI', 'XII', 'Alumni', 'SD / SMP'];

    public const MINAT = ['Seni Rupa & Desain', 'Arsitektur', 'Belum yakin'];

    /**
     * Asal lead. "form" = form pendaftaran situs; lainnya diinput admin.
     */
    public const SUMBER = [
        'form' => 'Form website',
        'whatsapp' => 'Chat WhatsApp',
        'instagram' => 'DM Instagram',
        'datang' => 'Datang ke cabang',
        'lainnya' => 'Lainnya',
    ];

    public const STATUS = [
        'baru' => 'Baru',
        'dihubungi' => 'Sudah dihubungi',
        'trial' => 'Ikut trial class',
        'daftar' => 'Mendaftar program',
        'batal' => 'Tidak lanjut',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['akses_lms_dikirim_pada' => 'datetime', 'capi_daftar_dikirim_pada' => 'datetime', 'izin_pemasaran' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Lead yang menjadi siswa ("Mendaftar program") dilaporkan sekali ke Meta CAPI, bila ada izin.
        static::created(function (Pendaftaran $pendaftaran): void {
            if ($pendaftaran->status === 'daftar') {
                $pendaftaran->laporkanPendaftaranKeMeta();
            }
        });

        static::updated(function (Pendaftaran $pendaftaran): void {
            if ($pendaftaran->status === 'daftar' && $pendaftaran->wasChanged('status')) {
                $pendaftaran->laporkanPendaftaranKeMeta();
            }
        });
    }

    /**
     * Data untuk mencocokkan lead dengan akun Meta, sudah dinormalkan tetapi BELUM di-hash.
     * Telepon: angka saja dengan kode negara, tanpa "+" dan nol di depan (6281234567890).
     *
     * @return array{ph?: string, fn?: string, em?: string}
     */
    public function dataPencocokanMeta(): array
    {
        return array_filter([
            'ph' => (string) preg_replace('/^(62|0)/', '62', (string) preg_replace('/\D/', '', (string) $this->whatsapp)),
            'fn' => mb_strtolower(trim(strtok((string) $this->nama, ' ') ?: '')),
            'em' => mb_strtolower(trim((string) $this->email)),
        ], filled(...));
    }

    /**
     * Kirim event "CompleteRegistration" ke Meta CAPI (sekali, hanya bila ada izin & CAPI aktif).
     */
    public function laporkanPendaftaranKeMeta(): void
    {
        if ($this->izin_pemasaran && ! $this->capi_daftar_dikirim_pada
            && Integrasi::aktif('meta_pixel_id') && Integrasi::aktif('meta_capi_token')) {
            KirimPendaftaranKeMeta::dispatchAfterResponse($this);
        }
    }

    /**
     * Cabang yang menangani pendaftar ini (pendaftar online ke cabang bawaan).
     */
    /**
     * Klik WhatsApp di situs yang kodenya disebut calon siswa di chat.
     *
     * @return BelongsTo<KlikWhatsapp, $this>
     */
    public function klikWhatsapp(): BelongsTo
    {
        return $this->belongsTo(KlikWhatsapp::class, 'kode_wa', 'kode');
    }

    public function cabangTujuan(): ?Cabang
    {
        $kode = $this->cabang === 'online' ? Pengaturan::ambil('cabang_online') : $this->cabang;

        return Cabang::query()->where('kode', $kode)->first() ?? Cabang::query()->terurut()->first();
    }

    public function namaCabang(): string
    {
        return $this->cabang === 'online' ? 'Kelas Online' : (string) $this->cabangTujuan()?->nama;
    }

    /**
     * Link wa.me berisi pesan pendaftaran trial class yang sudah terisi.
     */
    public function whatsappUrl(): string
    {
        $pesan = collect([
            "Halo Admin Villa Merah ({$this->namaCabang()}), saya ingin daftar trial class.",
            "Nama: {$this->nama}",
            "Peran: {$this->peran}",
            "Kelas: {$this->kelas}",
            "Minat: {$this->minat}",
            $this->catatan ? "Catatan: {$this->catatan}" : null,
        ])->filter()->implode("\n");

        return 'https://wa.me/'.$this->cabangTujuan()?->wa.'?text='.rawurlencode($pesan);
    }

    /**
     * Ada pendaftaran lain dari nomor WhatsApp yang sama dalam 24 jam terakhir?
     * Nomor dibandingkan dalam bentuk 62xxx, apa pun format penulisannya.
     */
    public function pernahDaftarDalam24Jam(): bool
    {
        $inti = preg_replace('/^(\+62|62|0)/', '', $this->whatsapp);

        return static::query()
            ->whereKeyNot($this->getKey())
            ->whereIn('whatsapp', ['0'.$inti, '62'.$inti, '+62'.$inti])
            ->where('created_at', '>=', now()->subDay())
            ->exists();
    }

    /**
     * Link wa.me untuk admin menghubungi pendaftar.
     */
    public function whatsappPendaftarUrl(): string
    {
        $nomor = preg_replace('/^(\+62|62|0)/', '62', $this->whatsapp);

        return "https://wa.me/{$nomor}";
    }
}
