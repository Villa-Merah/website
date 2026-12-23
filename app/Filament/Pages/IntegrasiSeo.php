<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\KhususSuperadmin;
use App\Jobs\KirimLeadKeMeta;
use App\Models\Pengaturan;
use App\Models\PersetujuanCookie;
use App\Support\GambarResponsif;
use App\Support\Integrasi;
use App\Support\WaktuLokal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Throwable;
use UnitEnum;

/**
 * Koneksi Google (Search Console, Analytics, Tag Manager), Bing, Meta Pixel + CAPI,
 * TikTok Pixel, dan meta tag bawaan situs.
 */
class IntegrasiSeo extends Page
{
    use KhususSuperadmin;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Situs';

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Integrasi & SEO';

    protected static ?string $title = 'Integrasi & SEO';

    protected static ?string $slug = 'integrasi-seo';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $integrasi = Pengaturan::ambil('integrasi', []);
        $seo = Pengaturan::ambil('seo', []);

        $this->form->fill([
            'seo' => [...$seo, 'gambar_og' => null],
            'integrasi' => [...$integrasi, 'meta_capi_token' => null, 'hapus_token' => false, 'tiktok_events_token' => null, 'hapus_token_tiktok' => false],
            'cookie' => [...Pengaturan::ambil('cookie', ['aktif' => true]), 'minta_ulang' => false],
            'privasi' => ['isi' => Pengaturan::ambil('privasi.isi')],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $tokenTersimpan = Integrasi::aktif('meta_capi_token');
        $tokenTiktokTersimpan = Integrasi::aktif('tiktok_events_token');

        return $schema
            ->statePath('data')
            ->components([
                Tabs::make()->persistTabInQueryString()->tabs([
                    Tab::make('SEO Umum')->icon(Heroicon::OutlinedMagnifyingGlass)->components([
                        TextInput::make('seo.judul')->label('Judul situs (title bawaan)')->maxLength(70)
                            ->helperText('Tampil di tab browser & Google untuk halaman yang tidak punya judul sendiri. Maks. 60–70 karakter.'),
                        Textarea::make('seo.deskripsi')->label('Meta deskripsi bawaan')->rows(3)->maxLength(170)
                            ->helperText('120–160 karakter. Dipakai juga di llms.txt untuk mesin AI.'),
                        TextInput::make('seo.kata_kunci')->label('Meta keywords')->autocomplete('off')->placeholder('bimbel gambar, les gambar FSRD, persiapan tes gambar arsitektur')
                            ->helperText('Google tidak lagi memakai meta keywords untuk ranking, tapi beberapa mesin lain masih membacanya.'),
                        FileUpload::make('seo.gambar_og')->label('Gambar share bawaan (Open Graph)')->image()->acceptedFileTypes(GambarResponsif::TIPE_UNGGAHAN)->disk('public')->directory('situs/og')->visibility('public')
                            ->maxSize(5 * 1024)
                            ->helperText(fn (): string => 'Ukuran ideal 1200×630 px. Tampil saat link dibagikan di WhatsApp/Facebook. Kosongkan untuk tetap memakai gambar sekarang.'),
                        Text::make(new HtmlString('File untuk mesin pencari & AI dibuat otomatis: <a class="underline" href="'.route('sitemap').'" target="_blank">sitemap.xml</a>, <a class="underline" href="'.route('robots').'" target="_blank">robots.txt</a>, <a class="underline" href="'.route('llms').'" target="_blank">llms.txt</a>.')),
                    ]),
                    Tab::make('Google & Bing')->icon(Heroicon::OutlinedGlobeAlt)->components([
                        Section::make('Google Search Console')->description('Search Console → Tambahkan properti → Awalan URL → metode "Tag HTML". Tempel tag atau kodenya saja.')->components([
                            TextInput::make('integrasi.google_verifikasi')->label('Kode verifikasi Google')
                                ->placeholder('<meta name="google-site-verification" content="…">')
                                ->dehydrateStateUsing(fn (?string $state) => self::ambilContent($state)),
                            Text::make(new HtmlString('Setelah terverifikasi, kirim sitemap di Search Console: <code>'.e(route('sitemap')).'</code>')),
                        ]),
                        Section::make('Google Analytics 4 & Tag Manager')->description('Pilih salah satu. Jika GA4 sudah dipasang lewat Tag Manager, kosongkan ID GA4 agar tidak terhitung dua kali.')->columns(2)->components([
                            TextInput::make('integrasi.ga4_id')->label('GA4 Measurement ID')->placeholder('G-XXXXXXXXXX')
                                ->regex('/^G-[A-Z0-9]{4,20}$/')->validationMessages(['regex' => 'Format: G- diikuti huruf/angka, mis. G-AB12CD34EF.']),
                            TextInput::make('integrasi.gtm_id')->label('Google Tag Manager ID')->placeholder('GTM-XXXXXXX')
                                ->regex('/^GTM-[A-Z0-9]{4,12}$/')->validationMessages(['regex' => 'Format: GTM- diikuti huruf/angka, mis. GTM-AB12CD3.']),
                        ]),
                        Section::make('Bing Webmaster Tools')->components([
                            TextInput::make('integrasi.bing_verifikasi')->label('Kode verifikasi Bing (msvalidate.01)')
                                ->dehydrateStateUsing(fn (?string $state) => self::ambilContent($state)),
                        ]),
                    ]),
                    Tab::make('Meta (Facebook & Instagram)')->icon(Heroicon::OutlinedMegaphone)->components([
                        Section::make('Meta Pixel')->columns(2)->components([
                            TextInput::make('integrasi.meta_pixel_id')->label('Pixel / Dataset ID')->placeholder('123456789012345')
                                ->regex('/^\d{10,20}$/')->validationMessages(['regex' => 'Pixel ID berupa 10–20 digit angka.']),
                            TextInput::make('integrasi.meta_verifikasi')->label('Verifikasi domain (facebook-domain-verification)')
                                ->dehydrateStateUsing(fn (?string $state) => self::ambilContent($state)),
                        ]),
                        Section::make('Conversions API (CAPI)')
                            ->description('Mengirim event "Lead" dari server setiap ada pendaftar trial class, termasuk saat browser memblokir Pixel. Data pribadi dikirim dalam bentuk hash SHA-256.')
                            ->columns(2)
                            ->components([
                                TextInput::make('integrasi.meta_capi_token')->label('Access token CAPI')->password()->revealable()
                                    // "new-password" mencegah browser mengisi otomatis dengan password login yang tersimpan.
                                    ->autocomplete('new-password')
                                    ->regex('/^\s*EAA[A-Za-z0-9]{50,}\s*$/')
                                    ->validationMessages(['regex' => 'Token Meta selalu diawali "EAA" dan panjangnya ratusan karakter. Salin ulang dari Events Manager.'])
                                    ->placeholder($tokenTersimpan ? '•••••• tersimpan (kosongkan untuk tidak mengubah)' : 'Events Manager → Pengaturan → Buat token akses')
                                    ->columnSpanFull(),
                                TextInput::make('integrasi.meta_test_event_code')->label('Test event code (opsional)')->placeholder('TEST12345')
                                    ->helperText('Isi hanya saat menguji di Events Manager → Uji Event. Kosongkan setelah selesai.'),
                                Toggle::make('integrasi.hapus_token')->label('Hapus token tersimpan')->visible($tokenTersimpan),
                            ]),
                    ]),
                    Tab::make('Cookie & Privasi')->icon(Heroicon::OutlinedShieldCheck)->components([
                        Section::make('Banner persetujuan cookie')
                            ->description('Opt-in sesuai UU PDP: Google Analytics, Meta Pixel/CAPI, dan TikTok Pixel baru mengirim data setelah pengunjung setuju. Statistik pengunjung bawaan situs tetap berjalan karena tidak memakai cookie dan tidak menyimpan IP.')
                            ->columns(2)
                            ->components([
                                Toggle::make('cookie.aktif')->label('Tampilkan banner cookie')->default(true)->columnSpanFull()
                                    ->helperText('Jika dimatikan, semua tracking langsung aktif tanpa meminta izin. Tidak disarankan.'),
                                TextInput::make('cookie.judul')->label('Judul banner')->maxLength(80),
                                Toggle::make('cookie.minta_ulang')->label('Minta semua pengunjung memilih ulang')
                                    ->helperText('Aktifkan saat kebijakan atau daftar tracking berubah. Versi kebijakan dinaikkan saat disimpan.'),
                                Textarea::make('cookie.teks')->label('Teks banner')->rows(3)->maxLength(400)->columnSpanFull(),
                                Text::make(fn (): string => self::ringkasanPersetujuan())->columnSpanFull(),
                            ]),
                        Section::make('Halaman Kebijakan Privasi')
                            ->description(new HtmlString('Tampil di <a class="underline" href="'.route('privasi').'" target="_blank">'.e(route('privasi')).'</a>. Templat awal wajib ditinjau sebelum situs online.'))
                            ->components([
                                RichEditor::make('privasi.isi')->hiddenLabel()
                                    ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                                    ->fileAttachments(false),
                            ]),
                    ]),
                    Tab::make('TikTok')->icon(Heroicon::OutlinedMusicalNote)->components([
                        TextInput::make('integrasi.tiktok_pixel_id')->label('TikTok Pixel ID')->placeholder('C1A2B3C4D5E6F7G8H9I0')
                            ->regex('/^[A-Za-z0-9]{10,30}$/')->validationMessages(['regex' => 'Pixel ID TikTok berupa 10–30 huruf/angka.'])
                            ->helperText('TikTok Ads Manager → Assets → Events → Web Events. Event "SubmitForm" dikirim otomatis saat form trial class terkirim.'),
                        Section::make('Events API')
                            ->description('Mengirim event "SubmitForm" dari server setiap ada pendaftar trial class, termasuk saat browser memblokir Pixel. Email dan nomor HP dikirim dalam bentuk hash SHA-256.')
                            ->columns(2)
                            ->components([
                                TextInput::make('integrasi.tiktok_events_token')->label('Access token Events API')->password()->revealable()
                                    ->autocomplete('new-password')
                                    ->regex('/^\s*[A-Za-z0-9]{20,}\s*$/')
                                    ->validationMessages(['regex' => 'Token TikTok berupa huruf/angka tanpa spasi. Salin ulang dari Events Manager.'])
                                    ->placeholder($tokenTiktokTersimpan ? '•••••• tersimpan (kosongkan untuk tidak mengubah)' : 'Web Events → pixel → Settings → Events API → Generate Access Token')
                                    ->columnSpanFull(),
                                TextInput::make('integrasi.tiktok_test_event_code')->label('Test event code (opsional)')->placeholder('TEST12345')
                                    ->helperText('Isi hanya saat menguji di Events Manager → Test Events. Kosongkan setelah selesai.'),
                                Toggle::make('integrasi.hapus_token_tiktok')->label('Hapus token tersimpan')->visible($tokenTiktokTersimpan),
                            ]),
                    ]),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan')->submit('simpan'),
                        Action::make('ujiCapi')->label('Kirim event uji ke Meta CAPI')->color('gray')
                            ->visible(fn (): bool => Integrasi::aktif('meta_pixel_id') && Integrasi::aktif('meta_capi_token'))
                            ->action(fn () => $this->ujiCapi()),
                    ]),
                ]),
        ]);
    }

    public function simpan(): void
    {
        $data = $this->form->getState();
        $lama = Pengaturan::ambil('integrasi', []);
        $integrasi = collect($data['integrasi'] ?? [])->map(fn ($nilai) => is_string($nilai) ? trim($nilai) : $nilai)->all();

        $integrasi['meta_capi_token'] = match (true) {
            (bool) ($integrasi['hapus_token'] ?? false) => null,
            filled($integrasi['meta_capi_token'] ?? null) => Integrasi::enkripsi($integrasi['meta_capi_token']),
            default => $lama['meta_capi_token'] ?? null,
        };
        $integrasi['tiktok_events_token'] = match (true) {
            (bool) ($integrasi['hapus_token_tiktok'] ?? false) => null,
            filled($integrasi['tiktok_events_token'] ?? null) => Integrasi::enkripsi($integrasi['tiktok_events_token']),
            default => $lama['tiktok_events_token'] ?? null,
        };
        unset($integrasi['hapus_token'], $integrasi['hapus_token_tiktok']);

        $seo = [...Pengaturan::ambil('seo', []), ...collect($data['seo'] ?? [])->except('gambar_og')->all()];
        if (filled($data['seo']['gambar_og'] ?? null)) {
            $seo['gambar_og'] = 'storage/'.$data['seo']['gambar_og'];
        }

        $cookieLama = Pengaturan::ambil('cookie', []);
        $cookie = collect($data['cookie'] ?? [])->except('minta_ulang')->all();
        $versi = (int) ($cookieLama['versi'] ?? 1);
        $cookie['versi'] = (string) (($data['cookie']['minta_ulang'] ?? false) ? $versi + 1 : $versi);

        $privasiLama = Pengaturan::ambil('privasi', []);
        $isiPrivasi = $data['privasi']['isi'] ?? null;

        Pengaturan::simpan('integrasi', $integrasi);
        Pengaturan::simpan('seo', $seo);
        Pengaturan::simpan('cookie', $cookie);
        Pengaturan::simpan('privasi', [
            'isi' => $isiPrivasi,
            'diperbarui' => $isiPrivasi !== ($privasiLama['isi'] ?? null) ? WaktuLokal::hariIni()->toDateString() : ($privasiLama['diperbarui'] ?? WaktuLokal::hariIni()->toDateString()),
        ]);

        $this->mount();

        Notification::make()->success()->title('Integrasi & SEO disimpan')->send();
    }

    /**
     * Kirim satu event PageView uji untuk memastikan Pixel ID & token benar.
     */
    public function ujiCapi(): void
    {
        try {
            $response = Http::timeout(8)->asJson()->post(
                'https://graph.facebook.com/'.KirimLeadKeMeta::VERSI_API.'/'.Integrasi::get('meta_pixel_id').'/events?access_token='.urlencode((string) Integrasi::get('meta_capi_token')),
                array_filter([
                    'data' => [[
                        'event_name' => 'PageView',
                        'event_time' => time(),
                        'event_id' => 'uji-'.Str::uuid(),
                        'action_source' => 'website',
                        'event_source_url' => url('/'),
                        'user_data' => ['client_user_agent' => request()->userAgent(), 'client_ip_address' => request()->ip()],
                    ]],
                    'test_event_code' => Integrasi::get('meta_test_event_code'),
                ]),
            );
        } catch (Throwable $e) {
            Notification::make()->danger()->title('Tidak bisa terhubung ke Meta')->body($e->getMessage())->send();

            return;
        }

        $response->successful()
            ? Notification::make()->success()->title('Terhubung ke Meta CAPI')->body('Event uji diterima ('.$response->json('events_received').' event). Cek di Events Manager → Uji Event.')->send()
            : Notification::make()->danger()->title('Meta menolak event uji')->body((string) $response->json('error.message'))->send();
    }

    /**
     * Ringkasan pilihan pengunjung 30 hari terakhir (bukti persetujuan tersimpan di tabel persetujuan_cookie).
     */
    private static function ringkasanPersetujuan(): string
    {
        $data = PersetujuanCookie::query()->where('created_at', '>=', now()->subDays(30));
        $total = (clone $data)->count();

        if ($total === 0) {
            return 'Belum ada pengunjung yang memilih dalam 30 hari terakhir.';
        }

        $persen = fn (string $kolom): string => number_format((clone $data)->where($kolom, true)->count() / $total * 100, 0).'%';

        return "30 hari terakhir: {$total} pilihan tercatat. Setuju analitik {$persen('analitik')}, setuju pemasaran {$persen('pemasaran')}.";
    }

    /**
     * Terima tag <meta ... content="KODE"> utuh atau kodenya saja.
     */
    private static function ambilContent(?string $nilai): ?string
    {
        if (blank($nilai)) {
            return null;
        }

        return preg_match('/content=["\']([^"\']+)["\']/', $nilai, $cocok) ? $cocok[1] : trim(strip_tags($nilai));
    }
}
