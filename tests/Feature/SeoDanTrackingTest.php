<?php

namespace Tests\Feature;

use App\Filament\Pages\IntegrasiSeo;
use App\Jobs\KirimLeadKeTiktok;
use App\Models\Artikel;
use App\Models\Kunjungan;
use App\Models\Pengaturan;
use App\Models\User;
use App\Support\Integrasi;
use App\Support\SkorEeat;
use App\Support\StatistikPengunjung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class SeoDanTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function artikelLengkap(array $override = []): Artikel
    {
        return Artikel::query()->create([
            'judul' => 'Cara Lolos Tes Gambar ITB',
            'kata_kunci' => 'tes gambar itb',
            'meta_judul' => 'Cara Lolos Tes Gambar ITB: Panduan Lengkap',
            'meta_deskripsi' => 'Panduan tes gambar ITB dari pengajar Villa Merah: format ujian, cara latihan, kesalahan umum, dan tips agar karya menonjol di mata penilai.',
            'isi' => '<p>Tes gambar ITB adalah ujian langsung. '.str_repeat('Latihan rutin membantu siswa memahami komposisi dan perspektif. ', 120).'</p><h2>Format ujian</h2><p>Isi.</p><h2>Cara latihan</h2><p>Lihat <a href="/program">program</a>.</p>',
            'penulis_nama' => 'Rina Pengajar',
            'penulis_peran' => 'Pengajar Seni Rupa Villa Merah, alumni FSRD ITB',
            'penulis_bio' => 'Mengajar gambar sejak 2012 dan telah membimbing ratusan portofolio siswa yang diterima di FSRD ITB.',
            'peninjau_nama' => 'Budi Senior',
            'sumber' => [['judul' => 'SNPMB', 'url' => 'https://snpmb.id'], ['judul' => 'Admission ITB', 'url' => 'https://admission.itb.ac.id']],
            'tldr' => 'Tes gambar ITB menilai kemampuan menggambar langsung dalam waktu terbatas, jadi latihan rutin dengan simulasi waktu adalah kuncinya.',
            'faq' => [['tanya' => 'Berapa lama tesnya?', 'jawab' => 'Sekitar 2 jam.'], ['tanya' => 'Boleh pakai warna?', 'jawab' => 'Ikuti ketentuan tahun berjalan.']],
            'terbit_pada' => now()->subDay(),
            ...$override,
        ]);
    }

    public function test_skor_eeat_artikel_lengkap_100_dan_kosong_rendah(): void
    {
        $this->assertSame(100, $this->artikelLengkap()->skor_eeat);

        $kosong = SkorEeat::hitung(['judul' => 'Judul', 'isi' => '<p>Pendek.</p>']);
        $this->assertSame(0, $kosong['skor']);
        $this->assertCount(14, $kosong['cek']);
    }

    public function test_view_dihitung_sekali_per_sesi_dan_share_tercatat(): void
    {
        $artikel = $this->artikelLengkap();

        $this->get(route('artikel.show', $artikel))->assertOk();
        $this->get(route('artikel.show', $artikel))->assertOk();
        $this->assertSame(1, $artikel->refresh()->jumlah_view);

        $this->post(route('artikel.bagikan', $artikel), ['platform' => 'whatsapp'])->assertNoContent();
        $this->post(route('artikel.bagikan', $artikel), ['platform' => 'whatsapp'])->assertNoContent();
        $this->post(route('artikel.bagikan', $artikel), ['platform' => 'facebook'])->assertNoContent();
        $this->post(route('artikel.bagikan', $artikel), ['platform' => 'myspace'])->assertSessionHasErrors('platform');

        $artikel->refresh();
        $this->assertSame(3, $artikel->jumlah_share);
        $this->assertSame(['whatsapp' => 2, 'facebook' => 1], $artikel->share_platform);
    }

    public function test_halaman_artikel_punya_meta_seo_dan_schema(): void
    {
        $artikel = $this->artikelLengkap(['tag' => ['FSRD', 'portofolio']]);

        $this->get(route('artikel.show', $artikel))
            ->assertOk()
            ->assertSee('<title>Cara Lolos Tes Gambar ITB: Panduan Lengkap | Bimbel Gambar Villa Merah</title>', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="article:tag" content="FSRD">', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"reviewedBy":{"@type":"Person","name":"Budi Senior"}', false)
            ->assertSee('Ringkasan singkat')
            ->assertSee('Tentang penulis')
            ->assertSee('data-share-platform="whatsapp"', false);
    }

    public function test_artikel_noindex_tidak_masuk_sitemap(): void
    {
        $artikel = $this->artikelLengkap(['noindex' => true]);

        $this->get(route('artikel.show', $artikel))->assertSee('content="noindex, follow"', false);
        $this->get('/sitemap.xml')->assertDontSee(route('artikel.show', $artikel), false);
    }

    public function test_kunjungan_tercatat_kecuali_bot(): void
    {
        $this->get('/', ['User-Agent' => 'Mozilla/5.0 Chrome/130', 'Referer' => 'https://www.google.com/search?q=bimbel'])->assertOk();
        $this->get('/program', ['User-Agent' => 'Mozilla/5.0 Chrome/130'])->assertOk();
        $this->get('/', ['User-Agent' => 'Googlebot/2.1'])->assertOk();
        $this->get('/sitemap.xml', ['User-Agent' => 'Mozilla/5.0 Chrome/130'])->assertOk();

        $this->assertSame(2, Kunjungan::query()->count());
        $this->assertSame('google.com', Kunjungan::query()->where('path', '/')->value('sumber'));
        $this->assertSame(1, StatistikPengunjung::harian(1)->first()['unik']);
        $this->assertSame(2, StatistikPengunjung::harian(1)->first()['tayangan']);
        $this->assertSame(1, StatistikPengunjung::totalUnik());
        $this->assertSame(['google.com' => 1, 'Langsung / lainnya' => 1], StatistikPengunjung::sumber(30)->all());
    }

    public function test_skrip_tracking_hanya_muncul_jika_id_diisi(): void
    {
        $this->get('/')->assertDontSee('googletagmanager.com', false)->assertDontSee('fbevents.js', false)->assertDontSee('analytics.tiktok.com', false);

        Pengaturan::simpan('integrasi', [
            'gtm_id' => 'GTM-ABC1234', 'ga4_id' => 'G-AB12CD34EF', 'meta_pixel_id' => '123456789012345',
            'tiktok_pixel_id' => 'C1A2B3C4D5E6F7G8', 'google_verifikasi' => 'kodeGoogle123',
        ]);

        $this->get('/')
            ->assertSee("'dataLayer','GTM-ABC1234'", false)
            ->assertSee('gtag/js?id=G-AB12CD34EF', false)
            ->assertSee("fbq('init', '123456789012345')", false)
            // PageView membawa eventID unik agar cakupan ID peristiwa (deduplikasi) di Meta lengkap.
            ->assertSee("fbq('track', 'PageView', {}, { eventID: 'pv-", false)
            ->assertSee("ttq.load('C1A2B3C4D5E6F7G8')", false)
            ->assertSee('<meta name="google-site-verification" content="kodeGoogle123">', false);
    }

    public function test_pendaftaran_kirim_lead_ke_meta_capi_dan_pixel_dengan_event_id_sama(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345', 'meta_capi_token' => Integrasi::enkripsi('TOKEN-RAHASIA')]);

        $this->withUnencryptedCookie('_fbp', 'fb.1.123.456')
            ->withUnencryptedCookie('vm_consent', json_encode(['v' => '1', 'analitik' => true, 'pemasaran' => true]))
            ->kirimDaftar(['nama' => 'Rani Putri', 'whatsapp' => '0812 3456 7890', 'email' => 'Rani@Contoh.com', 'peran' => 'Siswa', 'kelas' => 'XII', 'minat' => 'Arsitektur', 'cabang' => 'bandung'])
            ->assertRedirect();

        $eventId = session('pendaftaran_event_id');
        $this->assertStringStartsWith('lead-', $eventId);

        Http::assertSent(function (Request $request) use ($eventId) {
            $event = $request['data'][0];

            return str_contains($request->url(), '/123456789012345/events?access_token=TOKEN-RAHASIA')
                && $event['event_name'] === 'Lead'
                && $event['event_id'] === $eventId
                && $event['user_data']['ph'] === [hash('sha256', '6281234567890')]
                && $event['user_data']['fn'] === [hash('sha256', 'rani')]
                && $event['user_data']['em'] === [hash('sha256', 'rani@contoh.com')]
                && $event['user_data']['fbp'] === 'fb.1.123.456';
        });

        $this->get('/kontak')->assertSee("fbq('track', 'Lead'", false)->assertSee($eventId, false)
            ->assertSee("fbq('init', '123456789012345', JSON.parse(", false)
            ->assertSee('6281234567890', false);

        // Hanya sekali, di halaman setelah form terkirim.
        $this->get('/kontak')->assertSee("fbq('init', '123456789012345');", false)->assertDontSee("fbq('track', 'Lead'", false);
    }

    public function test_data_pendaftar_tidak_diberikan_ke_pixel_tanpa_izin_pemasaran(): void
    {
        Http::fake();
        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345']);

        $this->withUnencryptedCookie('vm_consent', json_encode(['v' => '1', 'analitik' => true, 'pemasaran' => false]))
            ->kirimDaftar(['nama' => 'Rani Putri', 'whatsapp' => '+62 812-3456-7890', 'peran' => 'Siswa', 'kelas' => 'XII', 'minat' => 'Arsitektur', 'cabang' => 'bandung'])
            ->assertRedirect();

        $this->assertSame([], session('pendaftaran_pencocokan'));
        $this->get('/kontak')->assertSee("fbq('init', '123456789012345');", false);
    }

    public function test_pageview_dikirim_ke_meta_capi_dengan_event_id_sama_dengan_pixel(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345', 'meta_capi_token' => Integrasi::enkripsi('TOKEN-RAHASIA')]);

        $html = $this->withUnencryptedCookie('_fbp', 'fb.1.123.456')
            ->withUnencryptedCookie('vm_consent', json_encode(['v' => '1', 'analitik' => true, 'pemasaran' => true]))
            ->get('/program')
            ->assertOk()
            ->getContent();

        preg_match("/fbq\('track', 'PageView', \{\}, \{ eventID: '(pv-[0-9a-f-]{36})'/", $html, $cocok);
        $this->assertNotEmpty($cocok, 'PageView Pixel harus membawa eventID dari server.');

        Http::assertSent(fn (Request $request): bool => $request['data'][0]['event_name'] === 'PageView'
            && $request['data'][0]['event_id'] === $cocok[1]
            && $request['data'][0]['event_source_url'] === url('/program')
            && $request['data'][0]['user_data']['fbp'] === 'fb.1.123.456');
    }

    public function test_pageview_tidak_dikirim_ke_meta_capi_tanpa_izin_pemasaran_atau_untuk_bot(): void
    {
        Http::fake();
        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345', 'meta_capi_token' => Integrasi::enkripsi('TOKEN-RAHASIA')]);

        $this->withUnencryptedCookie('vm_consent', json_encode(['v' => '1', 'analitik' => true, 'pemasaran' => false]))->get('/')->assertOk();
        $this->withUnencryptedCookie('vm_consent', json_encode(['v' => '1', 'analitik' => true, 'pemasaran' => true]))
            ->withHeader('User-Agent', 'Googlebot/2.1')->get('/')->assertOk();

        Http::assertNothingSent();
    }

    public function test_tanpa_token_capi_tidak_mengirim_ke_meta(): void
    {
        Http::fake();
        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345']);

        $this->kirimDaftar(['nama' => 'Rani', 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII', 'minat' => 'Arsitektur', 'cabang' => 'bandung']);

        Http::assertNothingSent();
    }

    public function test_pendaftaran_kirim_submitform_ke_tiktok_events_api_dengan_event_id_sama_dengan_pixel(): void
    {
        Http::fake(['business-api.tiktok.com/*' => Http::response(['code' => 0, 'message' => 'OK'])]);
        Pengaturan::simpan('integrasi', ['tiktok_pixel_id' => 'CP25UPRC77UF1T0I8BS0', 'tiktok_events_token' => Integrasi::enkripsi('TOKENTIKTOK1234567890')]);

        $this->withUnencryptedCookie('_ttp', 'ttp-abc123')
            ->withUnencryptedCookie('vm_consent', json_encode(['v' => '1', 'analitik' => true, 'pemasaran' => true]))
            ->kirimDaftar(['nama' => 'Rani Putri', 'whatsapp' => '0812 3456 7890', 'email' => 'Rani@Contoh.com', 'peran' => 'Siswa', 'kelas' => 'XII', 'minat' => 'Arsitektur', 'cabang' => 'bandung'])
            ->assertRedirect();

        $eventId = session('pendaftaran_event_id');

        Http::assertSent(function (Request $request) use ($eventId): bool {
            $event = $request['data'][0];

            return $request->url() === KirimLeadKeTiktok::ENDPOINT
                && $request->header('Access-Token') === ['TOKENTIKTOK1234567890']
                && $request['event_source'] === 'web'
                && $request['event_source_id'] === 'CP25UPRC77UF1T0I8BS0'
                && $event['event'] === 'SubmitForm'
                && $event['event_id'] === $eventId
                && $event['user']['phone'] === hash('sha256', '+6281234567890')
                && $event['user']['email'] === hash('sha256', 'rani@contoh.com')
                && $event['user']['ttp'] === 'ttp-abc123';
        });
        Http::assertSentCount(1);

        $this->get('/kontak')->assertSee("ttq.track('SubmitForm'", false)->assertSee($eventId, false);
    }

    public function test_tiktok_events_api_tidak_dikirim_tanpa_izin_pemasaran(): void
    {
        Http::fake();
        Pengaturan::simpan('integrasi', ['tiktok_pixel_id' => 'CP25UPRC77UF1T0I8BS0', 'tiktok_events_token' => Integrasi::enkripsi('TOKENTIKTOK1234567890')]);

        $this->withUnencryptedCookie('vm_consent', json_encode(['v' => '1', 'analitik' => true, 'pemasaran' => false]))
            ->kirimDaftar(['nama' => 'Rani', 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII', 'minat' => 'Arsitektur', 'cabang' => 'bandung'])
            ->assertRedirect();

        Http::assertNothingSent();
    }

    public function test_token_tiktok_disimpan_terenkripsi_dan_tidak_hilang_saat_simpan_ulang(): void
    {
        $this->actingAs(User::factory()->create());
        $token = '3a3ab76d09f0d05d2fed09e7640023c5ZZ';

        Livewire::test(IntegrasiSeo::class)
            ->fillForm(['integrasi.tiktok_pixel_id' => 'CP25UPRC77UF1T0I8BS0', 'integrasi.tiktok_events_token' => $token])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertSame($token, Integrasi::get('tiktok_events_token'));
        $this->assertNotSame($token, Pengaturan::ambil('integrasi.tiktok_events_token'));

        Livewire::test(IntegrasiSeo::class)->fillForm(['integrasi.ga4_id' => 'G-ZZ99ZZ99ZZ'])->call('simpan')->assertHasNoFormErrors();
        $this->assertSame($token, Integrasi::get('tiktok_events_token'));

        Livewire::test(IntegrasiSeo::class)->fillForm(['integrasi.hapus_token_tiktok' => true])->call('simpan')->assertHasNoFormErrors();
        $this->assertNull(Integrasi::get('tiktok_events_token'));
    }

    public function test_halaman_integrasi_menyimpan_token_terenkripsi_dan_memvalidasi_id(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/integrasi-seo')->assertOk();

        Livewire::test(IntegrasiSeo::class)
            ->fillForm(['integrasi.ga4_id' => 'UA-12345'])
            ->call('simpan')
            ->assertHasFormErrors(['integrasi.ga4_id']);

        // Isian password yang terisi otomatis browser (bukan token Meta) ditolak.
        Livewire::test(IntegrasiSeo::class)
            ->fillForm(['integrasi.meta_capi_token' => 'Rahasia123'])
            ->call('simpan')
            ->assertHasFormErrors(['integrasi.meta_capi_token']);

        $token = 'EAA'.str_repeat('Bx7Kq2', 20);

        Livewire::test(IntegrasiSeo::class)
            ->fillForm([
                'integrasi.ga4_id' => 'G-AB12CD34EF',
                'integrasi.google_verifikasi' => '<meta name="google-site-verification" content="abcDEF123" />',
                'integrasi.meta_pixel_id' => '123456789012345',
                'integrasi.meta_capi_token' => $token,
                'seo.deskripsi' => 'Deskripsi situs baru.',
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertSame('abcDEF123', Integrasi::get('google_verifikasi'));
        $this->assertSame($token, Integrasi::get('meta_capi_token'));
        $this->assertNotSame($token, Pengaturan::ambil('integrasi.meta_capi_token'));

        // Menyimpan ulang tanpa mengisi token tidak menghapus token lama.
        Livewire::test(IntegrasiSeo::class)->fillForm(['integrasi.ga4_id' => 'G-ZZ99ZZ99ZZ'])->call('simpan')->assertHasNoFormErrors();
        $this->assertSame($token, Integrasi::get('meta_capi_token'));

        $this->get('/')->assertSee('<meta name="description" content="Deskripsi situs baru.">', false);
    }

    public function test_robots_dan_llms_txt(): void
    {
        $this->artikelLengkap();

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee(route('sitemap'));
        $this->get('/llms.txt')->assertOk()->assertSee('# Bimbel Gambar Villa Merah')->assertSee('Cara Lolos Tes Gambar ITB');
    }

    public function test_dashboard_admin_menampilkan_statistik(): void
    {
        $this->artikelLengkap();
        $this->get('/', ['User-Agent' => 'Mozilla/5.0 Chrome/130']);

        $this->actingAs(User::factory()->create())->get('/admin')->assertOk();
    }
}
