<?php

namespace Tests\Feature;

use App\Models\Artikel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KompresGambarArtikelTest extends TestCase
{
    use RefreshDatabase;

    public function test_gambar_isi_diubah_ke_webp_dan_isi_artikel_diperbarui(): void
    {
        Storage::fake('public');

        ob_start();
        imagepng(imagecreatetruecolor(2000, 1000));
        Storage::disk('public')->put('artikel/lampiran/wp-besar.png', (string) ob_get_clean());
        Storage::disk('public')->put('artikel/asli/wp-7.jpg', 'asli');
        Storage::disk('public')->put('artikel/wp-7-800.webp', 'varian');

        $artikel = Artikel::query()->create([
            'judul' => 'Artikel Bergambar',
            'isi' => '<p>Teks</p><img src="/storage/artikel/lampiran/wp-besar.png" alt="Contoh">',
            'terbit_pada' => now()->subDay(),
        ]);
        Artikel::query()->whereKey($artikel->id)->update(['sampul' => 'storage/artikel/wp-7', 'berkas_sampul' => 'artikel/asli/wp-7.jpg']);

        $this->artisan('artikel:kompres-gambar', ['--hapus-asli-sampul' => true])
            ->expectsOutputToContain('1 gambar diubah ke WebP di 1 artikel')
            ->assertSuccessful();

        $artikel->refresh();
        $this->assertStringContainsString('src="/storage/artikel/lampiran/wp-besar.webp"', $artikel->isi);
        Storage::disk('public')->assertMissing('artikel/lampiran/wp-besar.png');
        $this->assertSame(1200, getimagesize(Storage::disk('public')->path('artikel/lampiran/wp-besar.webp'))[0]);

        Storage::disk('public')->assertMissing('artikel/asli/wp-7.jpg');
        $this->assertNull($artikel->berkas_sampul);
        $this->assertSame('storage/artikel/wp-7', $artikel->sampul);
    }
}
