<?php

namespace Tests\Feature;

use App\Console\Commands\PaketKeTurunan;
use App\Filament\Resources\Programs\Pages\ManagePrograms;
use App\Models\Program;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProgramTurunanTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function utama(): Program
    {
        return Program::query()->utama()->where('aktif', true)->firstOrFail();
    }

    public function test_turunan_mengikuti_kategori_utama_dan_hanya_satu_tingkat(): void
    {
        $utama = $this->utama();
        $gold = Program::query()->create(['parent_id' => $utama->id, 'kode' => 'uji-gold', 'judul' => 'Gold', 'kategori' => 'Salah', 'aktif' => true]);

        $this->assertSame($utama->kategori, $gold->kategori);

        // Turunan dari turunan tidak diizinkan: menjadi program utama.
        $cucu = Program::query()->create(['parent_id' => $gold->id, 'kode' => 'uji-cucu', 'judul' => 'Cucu', 'kategori' => 'Lainnya', 'ringkas' => 'x', 'aktif' => true]);
        $this->assertNull($cucu->parent_id);

        $utama->update(['kategori' => 'Kategori Baru']);
        $this->assertSame('Kategori Baru', $gold->fresh()->kategori);
    }

    public function test_halaman_program_dan_detail_menampilkan_turunan(): void
    {
        $utama = $this->utama();
        $gold = Program::query()->create(['parent_id' => $utama->id, 'kode' => 'uji-gold', 'judul' => 'Kelas Gold', 'label' => 'Unggulan', 'biaya' => 'Rp 12.000.000', 'aktif' => true]);
        Program::query()->create(['parent_id' => $utama->id, 'kode' => 'uji-nonaktif', 'judul' => 'Kelas Tersembunyi', 'aktif' => false]);

        $this->get('/program')->assertSee('Kelas Gold')->assertSee(route('program.detail', $gold), false)->assertDontSee('Kelas Tersembunyi');

        $this->get(route('program.detail', $utama))
            ->assertSee('Pilihan program')
            ->assertSee('Kelas Gold')
            ->assertSee('Rp 12.000.000');

        $this->get(route('program.detail', $gold))
            ->assertOk()
            ->assertSee('Bagian dari program')
            ->assertSee($utama->judul)
            ->assertSee('<title>Kelas Gold · '.e($utama->judul), false);

        $this->get('/sitemap.xml')->assertSee(route('program.detail', $gold), false);

        // Program utama dinonaktifkan: turunannya ikut tersembunyi.
        $utama->update(['aktif' => false]);
        $this->get(route('program.detail', $gold))->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee(route('program.detail', $gold), false);
    }

    public function test_kartu_paket_menampilkan_spesifikasi_investasi_dan_diskon(): void
    {
        $utama = $this->utama();
        $utama->update(['detail' => ['jadwal' => 'Sabtu / Minggu']]);
        $gold = Program::query()->create([
            'parent_id' => $utama->id, 'kode' => 'uji-gold', 'judul' => 'Kelas Gold', 'label' => 'Paling lengkap',
            'untuk' => 'Kelas XII', 'durasi' => '9 bulan', 'biaya' => 'Rp 24.500.000', 'aktif' => true,
            'detail' => ['sesi' => '78 sesi · 120 menit', 'frekuensi' => 'Seminggu 1×', 'mulai' => 'Agustus 2027', 'akhir' => 'April 2028', 'kelas' => '10 per kelas', 'diskon' => 'Rp 6.000.000', 'fasilitas' => "Diktat, e-book, alat gambar\nArt Camp"],
        ]);
        Program::query()->create(['parent_id' => $utama->id, 'kode' => 'uji-silver', 'judul' => 'Kelas Silver', 'aktif' => true]);

        $this->get(route('program.detail', $utama))
            ->assertOk()
            ->assertSee('href="#paket"', false)
            ->assertSee('href="#paket-uji-gold"', false)
            ->assertSee('id="paket-uji-gold"', false)
            ->assertSeeInOrder(['Kelas XII', '78 sesi · 120 menit', 'Sabtu / Minggu', 'Seminggu 1×', 'Agustus 2027', 'April 2028', '9 bulan', '10 per kelas'])
            ->assertSee('Rp 24.500.000')
            ->assertSee('Rp 6.000.000')
            ->assertSee('Untuk 10 pendaftar pertama di bulan ini')
            ->assertSee('Art Camp')
            ->assertSee('Info lengkap')
            ->assertSee('href="'.route('program.detail', $gold).'" class="btn-cta"', false);

        // Halaman detail paket: diskon di kotak biaya, hari belajar diwarisi dari program utama.
        $this->get(route('program.detail', $gold))
            ->assertSee('Diskon spesial Rp 6.000.000')
            ->assertSee('Sabtu / Minggu');

        // Tombol daftar di halaman detail membawa nama paket ke catatan formulir.
        $this->get(route('kontak', ['paket' => $utama->judul.' – Kelas Gold']))
            ->assertSee('Saya tertarik paket '.e($utama->judul).' – Kelas Gold.', false);
    }

    public function test_admin_menambah_turunan_dari_baris_program_utama(): void
    {
        $this->actingAs(User::factory()->create());
        $utama = $this->utama();

        Livewire::test(ManagePrograms::class)
            ->callAction(TestAction::make('tambahTurunan')->table($utama), data: ['judul' => 'Platinum', 'kode' => 'uji-platinum', 'biaya' => 'Rp 15.000.000'])
            ->assertHasNoActionErrors();

        $platinum = Program::query()->where('kode', 'uji-platinum')->sole();
        $this->assertSame($utama->id, $platinum->parent_id);
        $this->assertSame($utama->kategori, $platinum->kategori);
    }

    public function test_perintah_paket_ke_turunan_membuat_turunan_tanpa_duplikat(): void
    {
        $utama = Program::query()->where('kode', 'srd-intensif')->firstOrFail();
        $utama->update(['paket' => ['Gold', 'Beasiswa*']]);

        $this->artisan('program:paket-ke-turunan', ['kode' => 'srd-intensif'])->expectsOutputToContain('2 program turunan dibuat')->assertSuccessful();
        $this->artisan('program:paket-ke-turunan', ['kode' => 'srd-intensif'])->expectsOutputToContain('0 program turunan dibuat')->assertSuccessful();

        $this->assertSame(['srd-intensif-gold', 'srd-intensif-beasiswa'], $utama->turunan()->pluck('kode')->all());
        $this->assertSame('snbt', PaketKeTurunan::akhiran('srd-intensif', 'Intensif SNBT'));
        $this->assertSame('intensif-usm-i-ii-iii-unpar', PaketKeTurunan::akhiran('arsitektur', 'Intensif USM I/II/III UNPAR'));
    }

    public function test_menu_admin_dipisah_per_kategori_program(): void
    {
        $this->actingAs(User::factory()->create());
        $senirupa = Program::query()->where('kategori', 'Seni Rupa & Desain')->first();
        $arsitektur = Program::query()->where('kategori', 'Arsitektur')->first();

        $this->get('/admin/program')
            ->assertOk()
            ->assertSee('href="'.ManagePrograms::getUrl(['kategori' => 'Seni Rupa & Desain']).'"', false)
            ->assertSee('href="'.ManagePrograms::getUrl(['kategori' => 'Arsitektur']).'"', false)
            ->assertSee('Semua program');

        Livewire::withQueryParams(['kategori' => 'Arsitektur'])
            ->test(ManagePrograms::class)
            ->assertSee('Program Arsitektur')
            ->assertCanSeeTableRecords([$arsitektur])
            ->assertCanNotSeeTableRecords([$senirupa])
            ->mountAction('create')
            ->assertSchemaStateSet(['kategori' => 'Arsitektur', 'aktif' => true]);
    }

    public function test_turunan_mengikuti_metode_dan_jenis_program_utama(): void
    {
        $utama = Program::query()->create(['kode' => 'uji-online', 'kategori' => 'Seni Rupa & Desain', 'metode' => 'Online', 'jenis' => 'Intensif', 'judul' => 'SR Online Intensif', 'ringkas' => 'x', 'aktif' => true]);
        $bronze = Program::query()->create(['parent_id' => $utama->id, 'kode' => 'uji-online-bronze', 'judul' => 'Bronze', 'metode' => 'Offline', 'aktif' => true]);

        $this->assertSame(['Online', 'Intensif'], [$bronze->metode, $bronze->jenis]);
        $this->assertSame('Online · Intensif', $bronze->labelMetode());

        $utama->update(['metode' => 'Hybrid', 'jenis' => null]);
        $this->assertSame(['Hybrid', null], [$bronze->fresh()->metode, $bronze->fresh()->jenis]);
    }

    public function test_halaman_program_dikelompokkan_per_metode_belajar(): void
    {
        Program::query()->create(['kode' => 'uji-srol', 'kategori' => 'Seni Rupa & Desain', 'metode' => 'Online', 'jenis' => 'Reguler', 'judul' => 'SR Online Reguler', 'ringkas' => 'x', 'aktif' => true, 'urutan' => 0]);
        Program::query()->create(['kode' => 'uji-hybrid', 'kategori' => 'Seni Rupa & Desain', 'metode' => 'Hybrid', 'judul' => 'Hybrid Senirupa Desain', 'ringkas' => 'x', 'aktif' => true, 'urutan' => 0]);

        // Urutan metode tetap Offline → Online → Hybrid walau urutan programnya berbeda.
        $this->get('/program')
            ->assertOk()
            ->assertSee('id="seni-rupa-desain-online"', false)
            ->assertSeeInOrder(['id="seni-rupa-desain-offline"', 'id="seni-rupa-desain-online"', 'SR Online Reguler', 'id="seni-rupa-desain-hybrid"', 'Hybrid Senirupa Desain'], false)
            ->assertSee('Live streaming');

        // Kelas tatap muka tanpa judul "Offline"; menu atas memberi label metode selain Offline.
        $this->get('/program')->assertDontSee('(Tatap muka)');
        $this->get('/')->assertSee('Online · Reguler');
        $this->assertSame('Reguler', (new Program(['metode' => 'Offline', 'jenis' => 'Reguler']))->labelMetode());
    }
}
