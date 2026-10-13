<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule daily queue reset at midnight
Schedule::command('queue:reset-daily')
    ->daily()
    ->at('00:01')
    ->description('Reset daily queue numbers at midnight');

// Reset demo: database kembali ke data awal setiap hari pukul 02:00.
// Hanya aktif bila APP_DEMO=true di server demo (lihat config/app.php).
Schedule::command('demo:reset', ['--force'])
    ->daily()
    ->at('02:00')
    ->description('Hapus data demo dan kembalikan ke data awal (migrate:fresh + seed)');

// Watcher kesehatan bridging (pola Omega http_bridging_watcher): cek ringan
// tiap jam agar petugas tahu sistem mana yang down sebelum antrean menumpuk.
Schedule::command('bridging:cek-kesehatan')
    ->hourly()
    ->description('Periksa konektivitas tiap sistem bridging dan simpan hasilnya');
