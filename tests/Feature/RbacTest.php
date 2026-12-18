<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Artikels\Pages\CreateArtikel;
use App\Filament\Resources\Artikels\Pages\EditArtikel;
use App\Filament\Resources\Pendaftarans\Pages\ManagePendaftarans;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Artikel;
use App\Models\Pendaftaran;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Widgets\AccountWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const MENU_SUPERADMIN = ['program', 'promo', 'cabang', 'jalur-masuk', 'video', 'pengguna', 'pengaturan-situs', 'integrasi-seo'];

    private const MENU_PENGAJAR = ['galeri', 'testimoni', 'alumni', 'faq', 'pendaftar'];

    private function pengguna(Peran $peran, ?string $cabang = null): User
    {
        return User::factory()->peran($peran, $cabang)->create();
    }

    private function lead(string $cabang, string $nama): Pendaftaran
    {
        return Pendaftaran::query()->create([
            'nama' => $nama, 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII',
            'minat' => 'Arsitektur', 'cabang' => $cabang,
        ]);
    }

    /**
     * @return array<string, array{Peran, int}>
     */
    public static function aksesPanel(): array
    {
        return [
            'superadmin' => [Peran::Superadmin, 200],
            'pengajar' => [Peran::Pengajar, 200],
            'kontributor' => [Peran::Kontributor, 200],
            'cs' => [Peran::Cs, 200],
            'siswa/ortu' => [Peran::SiswaOrtu, 403],
            'tamu' => [Peran::Tamu, 403],
        ];
    }

    #[DataProvider('aksesPanel')]
    public function test_hanya_peran_staf_yang_bisa_masuk_panel_admin(Peran $peran, int $status): void
    {
        $this->actingAs($this->pengguna($peran))->get('/admin')->assertStatus($status);
    }

    public function test_superadmin_membuka_semua_menu(): void
    {
        $this->actingAs($this->pengguna(Peran::Superadmin));

        foreach ([...self::MENU_SUPERADMIN, ...self::MENU_PENGAJAR, 'artikel'] as $menu) {
            $this->get("/admin/{$menu}")->assertOk();
        }
    }

    public function test_pengajar_hanya_membuka_menu_konten_akademik(): void
    {
        $this->actingAs($this->pengguna(Peran::Pengajar, 'bandung'));

        foreach (self::MENU_PENGAJAR as $menu) {
            $this->get("/admin/{$menu}")->assertOk();
        }

        foreach ([...self::MENU_SUPERADMIN, 'artikel'] as $menu) {
            $this->get("/admin/{$menu}")->assertForbidden();
        }
    }

    public function test_kontributor_hanya_membuka_artikel(): void
    {
        $this->actingAs($this->pengguna(Peran::Kontributor));

        $this->get('/admin/artikel')->assertOk();

        foreach ([...self::MENU_SUPERADMIN, ...self::MENU_PENGAJAR] as $menu) {
            $this->get("/admin/{$menu}")->assertForbidden();
        }
    }

    public function test_pengajar_hanya_melihat_lead_cabangnya_tanpa_bisa_mengubah(): void
    {
        $bandung = $this->lead('bandung', 'Lead Bandung');
        $online = $this->lead('online', 'Lead Online');
        $jaksel = $this->lead('jakarta-selatan', 'Lead Jaksel');

        // Pendaftar online ditangani cabang Bandung (pengaturan bawaan cabang_online).
        $this->actingAs($this->pengguna(Peran::Pengajar, 'bandung'));

        Livewire::test(ManagePendaftarans::class)
            ->assertCanSeeTableRecords([$bandung, $online])
            ->assertCanNotSeeTableRecords([$jaksel])
            ->assertActionHidden('create')
            ->assertActionHidden('ekspor')
            ->assertActionHidden(TestAction::make('edit')->table($bandung))
            ->assertActionHidden(TestAction::make('delete')->table($bandung));

        Livewire::test(ManagePendaftarans::class)->call('eksporCsv')->assertForbidden();

        $this->actingAs($this->pengguna(Peran::Pengajar, 'jakarta-selatan'));
        Livewire::test(ManagePendaftarans::class)
            ->assertCanSeeTableRecords([$jaksel])
            ->assertCanNotSeeTableRecords([$bandung, $online]);
    }

    public function test_cs_hanya_membuka_menu_pendaftar(): void
    {
        $this->actingAs($this->pengguna(Peran::Cs));

        $this->get('/admin/pendaftar')->assertOk();

        foreach ([...self::MENU_SUPERADMIN, 'galeri', 'testimoni', 'alumni', 'faq', 'artikel'] as $menu) {
            $this->get("/admin/{$menu}")->assertForbidden();
        }
    }

    public function test_cs_mengelola_lead_semua_cabang_tanpa_hapus_ekspor_dan_akses_lms(): void
    {
        $bandung = $this->lead('bandung', 'Lead Bandung')->fresh();
        $jaksel = $this->lead('jakarta-selatan', 'Lead Jaksel');
        $jaksel->update(['status' => 'daftar']);

        $this->actingAs($this->pengguna(Peran::Cs));

        Livewire::test(ManagePendaftarans::class)
            ->assertCanSeeTableRecords([$bandung, $jaksel])
            ->assertActionVisible('create')
            ->assertActionVisible(TestAction::make('edit')->table($bandung))
            ->assertActionHidden(TestAction::make('delete')->table($bandung))
            ->assertActionHidden(TestAction::make('kirimAksesLms')->table($jaksel))
            ->assertActionHidden('ekspor')
            ->callAction(TestAction::make('edit')->table($bandung), data: ['status' => 'dihubungi', 'catatan_admin' => 'Sudah di-WA'])
            ->assertHasNoActionErrors()
            ->callAction('create', data: [
                'sumber' => 'whatsapp', 'nama' => 'Lead Manual', 'whatsapp' => '081234567891', 'peran' => 'Orang tua',
                'kelas' => 'XII', 'minat' => 'Arsitektur', 'cabang' => 'jakarta-selatan', 'status' => 'baru',
            ])
            ->assertHasNoActionErrors();

        $this->assertSame('dihubungi', $bandung->fresh()->status);
        $this->assertSame('Sudah di-WA', $bandung->fresh()->catatan_admin);
        $this->assertDatabaseHas('pendaftaran', ['nama' => 'Lead Manual', 'cabang' => 'jakarta-selatan']);

        Livewire::test(ManagePendaftarans::class)->call('eksporCsv')->assertForbidden();
    }

    public function test_kontributor_menulis_draf_tanpa_bisa_menerbitkan(): void
    {
        $kontributor = $this->pengguna(Peran::Kontributor);
        $this->actingAs($kontributor);

        Livewire::test(CreateArtikel::class)
            ->assertFormFieldDisabled('terbit_pada')
            ->fillForm(['judul' => 'Tips Sketsa Cepat', 'slug' => 'tips-sketsa-cepat', 'isi' => '<p>Isi artikel.</p>', 'faq' => [], 'sumber' => []])
            ->call('create')
            ->assertHasNoFormErrors();

        $artikel = Artikel::query()->where('slug', 'tips-sketsa-cepat')->sole();
        $this->assertSame($kontributor->id, $artikel->penulis_id);
        $this->assertNull($artikel->terbit_pada);

        // Pengaman di model: meski dikirim langsung, tanggal terbit dari kontributor diabaikan.
        $artikel->update(['terbit_pada' => now()]);
        $this->assertNull($artikel->fresh()->terbit_pada);
    }

    public function test_kontributor_tidak_bisa_mengubah_artikel_orang_lain_atau_yang_sudah_terbit(): void
    {
        $kontributor = $this->pengguna(Peran::Kontributor);
        $milikSendiri = Artikel::query()->forceCreate(['judul' => 'Draf Saya', 'slug' => 'draf-saya', 'isi' => '<p>x</p>', 'penulis_id' => $kontributor->id]);
        $sudahTerbit = Artikel::query()->forceCreate(['judul' => 'Terbit', 'slug' => 'terbit', 'isi' => '<p>x</p>', 'penulis_id' => $kontributor->id, 'terbit_pada' => now()->subDay()]);
        $milikOrang = Artikel::query()->forceCreate(['judul' => 'Orang Lain', 'slug' => 'orang-lain', 'isi' => '<p>x</p>', 'penulis_id' => $this->pengguna(Peran::Superadmin)->id]);

        $this->actingAs($kontributor);

        $this->get(EditArtikel::getUrl(['record' => $milikSendiri]))->assertOk();
        $this->get(EditArtikel::getUrl(['record' => $sudahTerbit]))->assertForbidden();
        $this->get(EditArtikel::getUrl(['record' => $milikOrang]))->assertNotFound();
    }

    public function test_dashboard_statistik_hanya_untuk_superadmin(): void
    {
        $this->actingAs($this->pengguna(Peran::Pengajar, 'bandung'));
        $this->assertSame([AccountWidget::class], Livewire::test(Dashboard::class)->instance()->getWidgets());

        $this->actingAs($this->pengguna(Peran::Superadmin));
        $this->assertGreaterThan(5, count(Livewire::test(Dashboard::class)->instance()->getWidgets()));
    }

    public function test_superadmin_mengatur_peran_dan_tidak_bisa_menghapus_diri_sendiri(): void
    {
        $superadmin = $this->pengguna(Peran::Superadmin);
        $this->actingAs($superadmin);

        Livewire::test(ManageUsers::class)
            ->callAction('create', data: [
                'name' => 'Bu Sari', 'email' => 'sari@contoh.test', 'peran' => Peran::Pengajar->value,
                'cabang_kode' => 'bandung', 'password' => 'RahasiaKuat2026',
            ])
            ->assertHasNoActionErrors()
            ->assertActionHidden(TestAction::make('delete')->table($superadmin));

        $sari = User::query()->where('email', 'sari@contoh.test')->sole();
        $this->assertSame(Peran::Pengajar, $sari->peran);
        $this->assertSame('bandung', $sari->cabang_kode);
        $sari->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        Livewire::test(ManageUsers::class)
            ->callAction(TestAction::make('reset2fa')->table($sari))
            ->assertHasNoActionErrors();
        $this->assertNull($sari->fresh()->app_authentication_secret);
    }

    public function test_password_pengguna_baru_wajib_kuat_dan_pengajar_wajib_punya_cabang(): void
    {
        $this->actingAs($this->pengguna(Peran::Superadmin));

        Livewire::test(ManageUsers::class)
            ->callAction('create', data: ['name' => 'X', 'email' => 'x@contoh.test', 'peran' => Peran::Pengajar->value, 'password' => 'pendek'])
            ->assertHasActionErrors(['password', 'cabang_kode']);
    }
}
