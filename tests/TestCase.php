<?php

namespace Tests;

use App\Support\PenjagaForm;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    /**
     * Kirim form pendaftaran seperti pengunjung sungguhan: form sudah dimuat
     * satu menit lalu dan honeypot kosong.
     *
     * @param  array<string, mixed>  $data
     */
    protected function kirimDaftar(array $data): TestResponse
    {
        return $this->post('/daftar', [
            PenjagaForm::TOKEN => Crypt::encryptString((string) now()->subMinute()->timestamp),
            ...$data,
        ]);
    }
}
