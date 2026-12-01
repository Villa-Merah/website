<?php

namespace Tests\Feature;

use App\Models\Faq;
use Database\Seeders\FaqJalurMasukSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaqDanMenuTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_halaman_faq_mengelompokkan_pertanyaan_dan_menampilkan_poin(): void
    {
        $this->seed(FaqJalurMasukSeeder::class);

        $this->get('/faq')
            ->assertOk()
            ->assertSeeInOrder(['Seputar Villa Merah', 'Jalur Masuk PTN', 'Portofolio Seni &amp; Desain'], false)
            ->assertSee('Apa itu SNBP?')
            ->assertSee('<li>Nilai rapor lengkap</li>', false)
            ->assertSee('"@type":"FAQPage"', false);
    }

    public function test_seeder_faq_aman_dijalankan_ulang_dan_tidak_masuk_beranda(): void
    {
        $this->seed(FaqJalurMasukSeeder::class);
        $jumlah = Faq::query()->count();
        $this->seed(FaqJalurMasukSeeder::class);

        $this->assertSame($jumlah, Faq::query()->count());
        $this->get('/')->assertDontSee('Apa itu SNBP?');
        $this->assertSame(Faq::query()->where('tampil_beranda', true)->count(), Faq::query()->where('kategori', 'Seputar Villa Merah')->count());
    }

    public function test_menu_berisi_faq_dan_akses_lms_tanpa_jalur_masuk(): void
    {
        config(['services.lms.url' => 'https://lms.contoh.test']);

        $this->get('/program')
            ->assertSee('href="'.route('faq').'"', false)
            ->assertSee('href="https://lms.contoh.test"', false)
            ->assertSee('Akses LMS')
            ->assertDontSee('>Jalur Masuk</a>', false);
    }
}
