<?php

namespace Tests\Feature;

use App\Filament\Resources\Promos\Pages\CreatePromo;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PromoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function promo(array $data = []): Promo
    {
        return Promo::query()->create([
            'nama_internal' => 'Promo Januari',
            'label' => 'Promo terbatas',
            'judul' => 'Gratis Biaya Pendaftaran',
            'deskripsi' => 'Untuk 10 pendaftar pertama bulan ini.',
            ...$data,
        ]);
    }

    public function test_promo_tayang_muncul_di_halaman_dengan_pengaturan_pemicu(): void
    {
        $promo = $this->promo(['pemicu' => 'scroll', 'scroll_persen' => 60, 'frekuensi' => 'hari', 'frekuensi_hari' => 7]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Gratis Biaya Pendaftaran')
            ->assertSee('data-pemicu="scroll"', false)
            ->assertSee('data-scroll="60"', false)
            ->assertSee('data-hari="7"', false)
            ->assertSee('href="'.route('kontak').'#daftar"', false)
            ->assertSee(route('promo.catat', $promo), false);
    }

    public function test_promo_hanya_di_halaman_yang_dipilih(): void
    {
        $this->promo(['halaman' => ['program', 'artikel.*']]);

        $this->get('/')->assertDontSee('data-promo', false);
        $this->get('/program')->assertSee('data-promo', false);
        $this->get('/artikel')->assertSee('data-promo', false);
    }

    public function test_promo_di_luar_jadwal_atau_nonaktif_tidak_tampil(): void
    {
        $this->promo(['judul' => 'Belum Mulai', 'mulai_pada' => now()->addDay()]);
        $this->promo(['judul' => 'Sudah Lewat', 'selesai_pada' => now()->subMinute()]);
        $this->promo(['judul' => 'Dimatikan', 'aktif' => false]);

        $this->get('/')->assertDontSee('data-promo', false);
    }

    public function test_promo_urutan_teratas_yang_dipilih_dan_hitung_mundur(): void
    {
        $this->promo(['judul' => 'Promo Kedua', 'urutan' => 2]);
        $this->promo(['judul' => 'Promo Utama', 'urutan' => 1, 'selesai_pada' => now()->addDays(3), 'hitung_mundur' => true, 'tujuan' => 'whatsapp']);

        $this->get('/')
            ->assertSee('Promo Utama')
            ->assertDontSee('Promo Kedua')
            ->assertSee('data-promo-hitung=', false)
            ->assertSee('https://wa.me/6285720070066?text=', false);
    }

    public function test_promo_tidak_muncul_tepat_setelah_mendaftar(): void
    {
        $this->promo();

        $this->followingRedirects()
            ->post('/daftar', ['nama' => 'Rani', 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII', 'minat' => 'Arsitektur', 'cabang' => 'bandung'])
            ->assertSee('Terima kasih, Rani!')
            ->assertDontSee('data-promo', false);
    }

    public function test_statistik_tampil_klik_tutup_tercatat_kecuali_pratinjau(): void
    {
        $promo = $this->promo();

        $this->post(route('promo.catat', $promo), ['aksi' => 'tampil'])->assertNoContent();
        $this->post(route('promo.catat', $promo), ['aksi' => 'tampil'])->assertNoContent();
        $this->post(route('promo.catat', $promo), ['aksi' => 'klik'])->assertNoContent();
        $this->post(route('promo.catat', $promo), ['aksi' => 'tutup', 'pratinjau' => '1'])->assertNoContent();
        $this->post(route('promo.catat', $promo), ['aksi' => 'hapus'])->assertSessionHasErrors('aksi');

        $promo->refresh();
        $this->assertSame([2, 1, 0], [$promo->jumlah_tampil, $promo->jumlah_klik, $promo->jumlah_tutup]);
        $this->assertSame(50.0, $promo->ctr());
    }

    public function test_admin_bisa_membuat_dan_mempratinjau_promo_nonaktif(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/promo')->assertOk();

        Livewire::test(CreatePromo::class)
            ->fillForm([
                'nama_internal' => 'Promo Art Camp',
                'judul' => 'Diskon Art Camp',
                'tombol_teks' => 'Lihat Program',
                'tujuan' => 'program',
                'pemicu' => 'langsung',
                'frekuensi' => 'sesi',
                'aktif' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $promo = Promo::query()->where('nama_internal', 'Promo Art Camp')->sole();

        $this->get('/')->assertDontSee('Diskon Art Camp');
        $this->get('/?promo_pratinjau='.$promo->id)
            ->assertSee('Diskon Art Camp')
            ->assertSee('Mode pratinjau admin')
            ->assertSee('data-frekuensi="selalu"', false);
    }

    public function test_promo_yang_sudah_punya_statistik_tetap_bisa_disimpan(): void
    {
        $this->actingAs(User::factory()->create());
        $promo = Promo::query()->create(['nama_internal' => 'Promo Lama', 'judul' => 'Diskon Lama', 'tombol_teks' => 'Info', 'tujuan' => 'whatsapp', 'pemicu' => 'langsung', 'frekuensi' => 'sesi']);
        $promo->forceFill(['jumlah_tampil' => 5, 'jumlah_klik' => 0, 'jumlah_tutup' => 5])->save();

        Livewire::test(EditPromo::class, ['record' => $promo->getRouteKey()])
            ->assertSee('Klik tombol')
            ->fillForm(['judul' => 'Diskon Spesial 5 JT'])
            ->call('save')
            ->assertHasNoFormErrors();

        $promo->refresh();
        $this->assertSame('Diskon Spesial 5 JT', $promo->judul);
        $this->assertSame(5, $promo->jumlah_tampil);
    }

    public function test_tamu_tidak_bisa_memakai_mode_pratinjau(): void
    {
        $promo = $this->promo(['aktif' => false]);

        $this->get('/?promo_pratinjau='.$promo->id)->assertDontSee('data-promo', false);
    }
}
