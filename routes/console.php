<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hapus data statistik lama (kunjungan, klik WhatsApp, bukti persetujuan cookie) > 25 bulan.
Schedule::command('model:prune')->daily()->at('03:00');
