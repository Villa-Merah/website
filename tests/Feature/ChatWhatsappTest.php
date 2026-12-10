<?php

namespace Tests\Feature;

use App\Models\Cabang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatWhatsappTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_widget_chat_menampilkan_pilihan_semua_cabang_dan_tautan_wa(): void
    {
        $cabang = Cabang::query()->terurut()->get();

        $respons = $this->get('/')
            ->assertOk()
            ->assertSee('data-chat-wa', false)
            ->assertSee('Buka live chat WhatsApp')
            ->assertSee('href="https://wa.me/'.$cabang->first()->wa.'"', false);

        foreach ($cabang as $item) {
            $respons->assertSee('name="cabang_chat" value="'.$item->wa.'"', false);
        }
    }

    public function test_widget_chat_tidak_tampil_bila_tidak_ada_nomor_wa(): void
    {
        Cabang::query()->update(['wa' => '']);

        $this->get('/')->assertOk()->assertDontSee('data-chat-wa', false);
    }
}
