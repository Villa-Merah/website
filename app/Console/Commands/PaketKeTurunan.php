<?php

namespace App\Console\Commands;

use App\Models\Program;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('program:paket-ke-turunan {kode? : Kode program utama (kosong = semua program utama)}')]
#[Description('Ubah label "paket" program utama (mis. Gold, Silver) menjadi program turunan yang bisa diisi sendiri.')]
class PaketKeTurunan extends Command
{
    public function handle(): int
    {
        $daftar = Program::query()->utama()
            ->when($this->argument('kode'), fn ($query, string $kode) => $query->where('kode', $kode))
            ->terurut()->get();

        $dibuat = 0;

        foreach ($daftar as $utama) {
            $urutan = (int) $utama->turunan()->max('urutan');

            foreach ($utama->paket ?? [] as $paket) {
                $judul = trim(rtrim((string) $paket, '*'));
                if ($judul === '') {
                    continue;
                }

                $kode = Str::limit($utama->kode.'-'.self::akhiran($utama->kode, $judul), 40, '');

                // Sudah ada (dari konversi sebelumnya atau dibuat manual): lewati.
                if (Program::query()->where('kode', $kode)->exists() || $utama->turunan()->where('judul', $judul)->exists()) {
                    continue;
                }

                Program::query()->create([
                    'parent_id' => $utama->id,
                    'kode' => $kode,
                    'judul' => $judul,
                    'kategori' => $utama->kategori,
                    'aktif' => true,
                    'urutan' => ++$urutan,
                ]);

                $this->line("+ {$utama->judul} → {$judul} (/program/{$kode})");
                $dibuat++;
            }
        }

        $this->info("{$dibuat} program turunan dibuat. Label paket tetap disimpan di program utama.");

        return self::SUCCESS;
    }

    /**
     * Bagian kode untuk turunan, tanpa mengulang kata terakhir kode utama.
     * Mis. "srd-intensif" + "Intensif SNBT" → "snbt"; "I/II/III" → "i-ii-iii".
     */
    public static function akhiran(string $kodeUtama, string $judul): string
    {
        $slug = Str::slug(str_replace(['/', '&'], ' ', $judul));
        $kataTerakhir = Str::afterLast($kodeUtama, '-');

        return str_starts_with($slug, $kataTerakhir.'-') ? Str::after($slug, $kataTerakhir.'-') : $slug;
    }
}
