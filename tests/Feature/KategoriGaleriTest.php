<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Filament\Resources\KategoriGaleris\Pages\ManageKategoriGaleris;
use App\Models\Galeri;
use App\Models\KategoriGaleri;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KategoriGaleriTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_kategori_baru_tampil_sebagai_bagian_di_halaman_galeri(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageKategoriGaleris::class)
            ->callAction(CreateAction::class, [
                'nama' => 'Gambar Perspektif',
                'slug' => 'perspektif',
                'deskripsi' => 'Latihan perspektif ruang untuk calon mahasiswa arsitektur.',
                'tata_letak' => 'masonry',
                'keterangan_foto' => '',
                'aktif' => true,
            ])
            ->assertHasNoActionErrors();

        $foto = Galeri::query()->firstOrFail();
        $foto->update(['kategori' => 'perspektif', 'judul' => 'Lorong Kampus']);

        $this->get(route('galeri'))
            ->assertOk()
            ->assertSee('id="perspektif"', false)
            ->assertSee('Gambar Perspektif')
            ->assertSee('Latihan perspektif ruang untuk calon mahasiswa arsitektur.')
            ->assertSee('Lorong Kampus');
    }

    public function test_karya_egrang_masuk_gambar_suasana_dan_karya_bebas_tersedia(): void
    {
        $this->assertSame(18, Galeri::query()->where('kategori', 'karya')->where('gambar', 'like', 'images/suasana-egrang-%')->count());
        $this->assertTrue(KategoriGaleri::query()->where('slug', 'karya-bebas')->exists());

        $this->get(route('galeri'))
            ->assertOk()
            ->assertSee('<h2 class="text-2xl">Gambar Suasana</h2>', false)
            ->assertSee('images/suasana-egrang-01-800.webp', false)
            // Karya Bebas belum berisi foto, jadi belum tampil.
            ->assertDontSee('id="karya-bebas"', false);
    }

    public function test_kategori_kosong_atau_nonaktif_tidak_tampil(): void
    {
        KategoriGaleri::factory()->create(['nama' => 'Kategori Kosong']);
        KategoriGaleri::query()->where('slug', 'art_camp')->update(['aktif' => false]);

        $this->get(route('galeri'))
            ->assertOk()
            ->assertDontSee('Kategori Kosong')
            ->assertDontSee('id="art-camp"', false)
            ->assertSee('id="karya"', false)
            ->assertSee('Gambar Narasi (Suasana)');
    }

    public function test_kategori_sistem_dan_berisi_foto_tidak_bisa_dihapus(): void
    {
        $this->actingAs(User::factory()->create());
        $sistem = KategoriGaleri::query()->where('slug', 'karya')->firstOrFail();
        $berisi = KategoriGaleri::factory()->create();
        Galeri::query()->firstOrFail()->update(['kategori' => $berisi->slug]);
        $kosong = KategoriGaleri::factory()->create();

        Livewire::test(ManageKategoriGaleris::class)
            ->assertActionHidden(TestAction::make('delete')->table($sistem))
            ->assertActionHidden(TestAction::make('delete')->table($berisi))
            ->callAction(TestAction::make('delete')->table($kosong));

        $this->assertFalse($sistem->delete());
        $this->assertModelExists($sistem);
        $this->assertModelExists($berisi);
        $this->assertModelMissing($kosong);
    }

    public function test_slug_tidak_berubah_saat_kategori_diedit(): void
    {
        $this->actingAs(User::factory()->create());
        $kategori = KategoriGaleri::query()->where('slug', 'art_camp')->firstOrFail();

        Livewire::test(ManageKategoriGaleris::class)
            ->callAction(TestAction::make('edit')->table($kategori), data: ['nama' => 'Art Camp Tahunan'])
            ->assertHasNoActionErrors();

        $kategori->update(['slug' => 'lain']);

        $this->assertSame('art_camp', $kategori->fresh()->slug);
        $this->assertSame('Art Camp Tahunan', $kategori->fresh()->nama);
    }

    public function test_pengajar_bisa_mengelola_kategori_galeri(): void
    {
        $pengajar = User::factory()->peran(Peran::Pengajar, 'bandung')->create();

        $this->actingAs($pengajar)->get('/admin/kategori-galeri')->assertOk();
    }

    public function test_foto_arsitektur_bisa_tampil_di_bagian_art_camp_beranda(): void
    {
        Galeri::query()->update(['tampil_beranda' => false]);
        Galeri::query()->create([
            'kategori' => 'arsitektur', 'judul' => 'Foto bersama dengan maket', 'alt' => 'Peserta memegang maket',
            'gambar' => 'images/hero.jpg', 'aktif' => true, 'tampil_beranda' => true, 'urutan' => 999,
        ]);

        $this->get('/')->assertOk()->assertSee('Foto bersama dengan maket');
    }
}
