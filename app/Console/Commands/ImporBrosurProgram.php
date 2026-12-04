<?php

namespace App\Console\Commands;

use App\Models\Program;
use App\Support\GambarResponsif;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('program:impor-brosur
    {mapping : File JSON: [{file, kode, label, induk?, judul?}]}
    {--folder=program/asli : Folder di disk public tempat file brosur asli}')]
#[Description('Pasang gambar brosur ke program sesuai daftar pemetaan. Turunan yang belum ada bisa dibuat (isi induk & judul). Aman dijalankan ulang.')]
class ImporBrosurProgram extends Command
{
    public function handle(): int
    {
        $daftar = json_decode((string) @file_get_contents((string) $this->argument('mapping')), true);

        if (! is_array($daftar)) {
            $this->error('File pemetaan tidak bisa dibaca atau bukan JSON.');

            return self::FAILURE;
        }

        $folder = trim((string) $this->option('folder'), '/');
        $gambarPerFile = [];
        $terpasang = 0;
        $dibuat = 0;

        foreach ($daftar as $baris) {
            $file = (string) ($baris['file'] ?? '');
            $program = Program::query()->where('kode', $baris['kode'] ?? '')->first();

            if (! $program && filled($baris['induk'] ?? null) && filled($baris['judul'] ?? null)) {
                $induk = Program::query()->utama()->where('kode', $baris['induk'])->first();
                if ($induk) {
                    $program = Program::query()->create([
                        'parent_id' => $induk->id,
                        'kode' => $baris['kode'],
                        'judul' => $baris['judul'],
                        'kategori' => $induk->kategori,
                        'aktif' => true,
                        'urutan' => (int) $induk->turunan()->max('urutan') + 1,
                    ]);
                    $this->line("+ turunan baru: {$induk->judul} → {$program->judul}");
                    $dibuat++;
                }
            }

            if (! $program) {
                $this->warn("Lewati {$file}: program \"{$baris['kode']}\" tidak ada.");

                continue;
            }

            $sudahWebp = Storage::disk('public')->exists('program/'.pathinfo($file, PATHINFO_FILENAME).'-800.webp');
            if (! $sudahWebp && ! Storage::disk('public')->exists("{$folder}/{$file}")) {
                $this->warn("Lewati {$file}: file tidak ditemukan di {$folder}.");

                continue;
            }

            // Satu file diproses sekali; hasil WebP yang sudah ada dipakai ulang.
            $gambar = $gambarPerFile[$file] ??= Storage::disk('public')->exists('program/'.pathinfo($file, PATHINFO_FILENAME).'-800.webp')
                ? 'storage/program/'.pathinfo($file, PATHINFO_FILENAME)
                : GambarResponsif::buat("{$folder}/{$file}", 'program');
            $brosur = $program->brosur ?? [];

            if (collect($brosur)->contains('gambar', $gambar)) {
                continue;
            }

            $brosur[] = [
                'gambar' => $gambar,
                'label' => $baris['label'] ?? null,
                'alt' => trim('Brosur '.$program->judul.' '.($baris['label'] ?? '')),
            ];
            $program->update(['brosur' => $brosur]);
            $terpasang++;
        }

        $this->info("{$terpasang} brosur dipasang, {$dibuat} turunan baru dibuat, ".count($gambarPerFile).' file diproses.');

        return self::SUCCESS;
    }
}
