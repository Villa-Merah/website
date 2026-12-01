<?php

namespace Tests\Feature;

use App\Models\Artikel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImporArtikelWordpressTest extends TestCase
{
    use RefreshDatabase;

    private string $berkas;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        ob_start();
        imagepng(imagecreatetruecolor(40, 30));
        $png = (string) ob_get_clean();

        Http::fake([
            'bimbelgambar.id/wp-content/uploads/*' => Http::response($png, 200, ['Content-Type' => 'image/png']),
        ]);

        $this->berkas = tempnam(sys_get_temp_dir(), 'wxr');
        file_put_contents($this->berkas, $this->wxr());
    }

    protected function tearDown(): void
    {
        @unlink($this->berkas);

        parent::tearDown();
    }

    public function test_artikel_terbit_dan_draf_diimpor_dengan_isi_bersih(): void
    {
        $this->artisan('artikel:impor-wordpress', ['berkas' => $this->berkas])
            ->expectsOutputToContain('Baru: 2')
            ->assertSuccessful();

        $terbit = Artikel::query()->where('slug', 'jurusan-desain-produk')->firstOrFail();

        $this->assertSame('Mengenal Jurusan Desain Produk & Prospeknya', $terbit->judul);
        $this->assertSame('Informasi Jurusan Seni & Desain', $terbit->kategori);
        $this->assertSame('2025-01-08 14:51:13', $terbit->terbit_pada->format('Y-m-d H:i:s'));
        $this->assertSame('Deskripsi SEO lama.', $terbit->meta_deskripsi);
        $this->assertSame('Kamal Fauzi', $terbit->penulis_nama);
        $this->assertStringStartsWith('storage/artikel/wp-10', $terbit->sampul);

        $this->assertStringNotContainsString('wp:', $terbit->isi);
        $this->assertStringNotContainsString('class=', $terbit->isi);
        $this->assertStringNotContainsString('<ol></ol>', $terbit->isi);
        $this->assertStringContainsString('<h2><strong>Apa itu Desain Produk?</strong></h2>', $terbit->isi);
        $this->assertStringContainsString('href="/artikel/tips-portofolio"', $terbit->isi);
        $this->assertMatchesRegularExpression('#<img src="/storage/artikel/lampiran/wp-[0-9a-f]{12}\.png" alt="Sketsa produk">#', $terbit->isi);
        Storage::disk('public')->assertExists('artikel/wp-10-800.webp');

        $draf = Artikel::query()->where('slug', 'tips-portofolio')->firstOrFail();
        $this->assertNull($draf->terbit_pada);
        $this->assertNull($draf->kategori);
    }

    public function test_impor_ulang_tidak_menggandakan_artikel(): void
    {
        $this->artisan('artikel:impor-wordpress', ['berkas' => $this->berkas])->assertSuccessful();
        $this->artisan('artikel:impor-wordpress', ['berkas' => $this->berkas])
            ->expectsOutputToContain('dilewati (sudah ada): 2')
            ->assertSuccessful();

        $this->assertSame(2, Artikel::query()->count());
    }

    public function test_alamat_artikel_lama_dialihkan_permanen(): void
    {
        $this->artisan('artikel:impor-wordpress', ['berkas' => $this->berkas, '--tanpa-gambar' => true])->assertSuccessful();

        $this->get('/jurusan-desain-produk/')->assertRedirect(route('artikel.show', 'jurusan-desain-produk'))->assertStatus(301);
        $this->get('/tips-portofolio')->assertNotFound();
        $this->get('/halaman-tidak-ada')->assertNotFound();
    }

    private function wxr(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" ?>
<rss version="2.0" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:wp="http://wordpress.org/export/1.2/">
<channel>
    <link>https://bimbelgambar.id</link>
    <wp:author><wp:author_login><![CDATA[kamal]]></wp:author_login><wp:author_display_name><![CDATA[Kamal Fauzi]]></wp:author_display_name></wp:author>
    <item>
        <title><![CDATA[Mengenal Jurusan Desain Produk &amp; Prospeknya]]></title>
        <dc:creator><![CDATA[kamal]]></dc:creator>
        <content:encoded><![CDATA[<!-- wp:heading {"style":{}} -->
<h2 class="wp-block-heading" style="font-size:25px"><strong>Apa itu Desain Produk?</strong></h2>
<!-- /wp:heading -->
<!-- wp:list {"ordered":true} --><ol class="wp-block-list"></ol><!-- /wp:list -->
<!-- wp:paragraph --><p>Baca juga <a href="https://bimbelgambar.id/tips-portofolio/">tips portofolio</a>.<strong></strong></p><!-- /wp:paragraph -->
<!-- wp:spacer --><div style="height:40px" aria-hidden="true" class="wp-block-spacer"></div><!-- /wp:spacer -->
<!-- wp:image --><figure class="wp-block-image size-large"><a href="https://bimbelgambar.id/wp-content/uploads/2025/01/sketsa.png"><img src="https://bimbelgambar.id/wp-content/uploads/2025/01/sketsa-1024x683.png" alt="Sketsa produk" class="wp-image-5" srcset="x 1w"/></a></figure><!-- /wp:image -->]]></content:encoded>
        <excerpt:encoded><![CDATA[]]></excerpt:encoded>
        <wp:post_id>1</wp:post_id>
        <wp:post_date><![CDATA[2025-01-08 14:51:13]]></wp:post_date>
        <wp:post_name><![CDATA[jurusan-desain-produk]]></wp:post_name>
        <wp:status><![CDATA[publish]]></wp:status>
        <wp:post_type><![CDATA[post]]></wp:post_type>
        <category domain="category" nicename="seni"><![CDATA[Informasi Jurusan Seni &amp; Desain]]></category>
        <wp:postmeta><wp:meta_key><![CDATA[_thumbnail_id]]></wp:meta_key><wp:meta_value><![CDATA[10]]></wp:meta_value></wp:postmeta>
        <wp:postmeta><wp:meta_key><![CDATA[_yoast_wpseo_metadesc]]></wp:meta_key><wp:meta_value><![CDATA[Deskripsi SEO lama.]]></wp:meta_value></wp:postmeta>
    </item>
    <item>
        <title><![CDATA[Tips Portofolio]]></title>
        <dc:creator><![CDATA[kamal]]></dc:creator>
        <content:encoded><![CDATA[<p>Isi draf.</p>]]></content:encoded>
        <wp:post_id>2</wp:post_id>
        <wp:post_date><![CDATA[2025-02-01 10:00:00]]></wp:post_date>
        <wp:post_name><![CDATA[tips-portofolio]]></wp:post_name>
        <wp:status><![CDATA[draft]]></wp:status>
        <wp:post_type><![CDATA[post]]></wp:post_type>
        <category domain="category" nicename="uncategorized"><![CDATA[Uncategorized]]></category>
    </item>
    <item>
        <title><![CDATA[sampul.png]]></title>
        <wp:post_id>10</wp:post_id>
        <wp:post_type><![CDATA[attachment]]></wp:post_type>
        <wp:status><![CDATA[inherit]]></wp:status>
        <wp:attachment_url><![CDATA[https://bimbelgambar.id/wp-content/uploads/2025/01/sampul.png]]></wp:attachment_url>
    </item>
</channel>
</rss>
XML;
    }
}
