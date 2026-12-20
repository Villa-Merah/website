<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal artikel dan promo selama ini diketik (atau diimpor) sebagai WIB tetapi tersimpan
 * seolah-olah UTC. Sejak admin memakai WIB, nilainya harus benar-benar UTC: geser 7 jam.
 */
return new class extends Migration
{
    private const KOLOM = [
        'artikel' => ['terbit_pada'],
        'promo' => ['mulai_pada', 'selesai_pada'],
    ];

    public function up(): void
    {
        $this->geser(-7);
    }

    public function down(): void
    {
        $this->geser(7);
    }

    private function geser(int $jam): void
    {
        DB::transaction(function () use ($jam): void {
            foreach (self::KOLOM as $tabel => $daftarKolom) {
                foreach (DB::table($tabel)->orderBy('id')->get(['id', ...$daftarKolom]) as $baris) {
                    $nilai = collect($daftarKolom)
                        ->filter(fn (string $kolom): bool => $baris->{$kolom} !== null)
                        ->mapWithKeys(fn (string $kolom): array => [$kolom => Carbon::parse($baris->{$kolom})->addHours($jam)->toDateTimeString()])
                        ->all();

                    if ($nilai !== []) {
                        DB::table($tabel)->where('id', $baris->id)->update($nilai);
                    }
                }
            }
        });
    }
};
