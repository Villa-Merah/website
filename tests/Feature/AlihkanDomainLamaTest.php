<?php

namespace Tests\Feature;

use Tests\TestCase;

class AlihkanDomainLamaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://bimbelgambar.id', 'app.domain_lama' => ['web.sivmi.id']]);
    }

    public function test_domain_lama_dialihkan_permanen_dengan_path_dan_query(): void
    {
        $this->get('https://web.sivmi.id/program/srd-xii?utm_source=instagram')
            ->assertStatus(301)
            ->assertRedirect('https://bimbelgambar.id/program/srd-xii?utm_source=instagram');
    }

    public function test_form_di_domain_lama_dialihkan_dengan_308(): void
    {
        $this->post('https://web.sivmi.id/kontak')
            ->assertStatus(308)
            ->assertRedirect('https://bimbelgambar.id/kontak');
    }

    public function test_domain_utama_tidak_dialihkan(): void
    {
        $this->get('https://bimbelgambar.id/up')->assertOk();
    }
}
