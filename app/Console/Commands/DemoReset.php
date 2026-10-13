<?php

namespace App\Console\Commands;

use App\Models\Settings\Setting_Fasilitas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reset lingkungan demo: menghapus seluruh data yang diinput pengunjung demo
 * dan mengembalikan database ke kondisi awal (struktur + data master + akun uji).
 *
 * Diatur lewat konfigurasi agar reset tidak berjalan di luar lingkungan yang
 * memang dibakukan untuk demo (mis. dipicu pipeline GitLab terjadwal atau cron
 * server demo pada jam tetap setiap hari).
 */
class DemoReset extends Command
{
    protected $signature = 'demo:reset {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Kembalikan database demo ke data awal (migrate:fresh + seed)';

    public function handle(): int
    {
        if (app()->environment(['production', 'testing'])) {
            $this->warn('demo:reset dilewati: lingkungan produksi/testing tidak boleh di-reset.');

            return self::FAILURE;
        }

        if (! config('app.demo')) {
            $this->warn('demo:reset dilewati: APP_DEMO=false. Set APP_DEMO=true pada .env server demo untuk mengaktifkan.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Semua data demo akan DIHAPUS (migrate:fresh + seed). Lanjut?')) {
            $this->line('Dibatalkan.');

            return self::SUCCESS;
        }

        $fasilitas = Setting_Fasilitas::aktif();

        $this->warn('Mengembalikan database ke kondisi awal...');
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
        $this->line(Artisan::output());

        Artisan::call('config:clear');
        Artisan::call('cache:clear');

        $this->muatUlangKatalogInaCbg();

        $fasilitas = Setting_Fasilitas::aktif();

        $this->info(
            'Demo direset pada '.now('Asia/Jakarta')->format('d-m-Y H:i').'. Modul aktif: '.
            ($fasilitas?->modulAktif()->count() ?? 0).' modul.'
        );

        return self::SUCCESS;
    }

    /**
     * Katalog tarif INA-CBG tidak ikut seeder (116.015 baris) — muat ulang
     * dari CSV lokal bila tabel baru saja kosong.
     */
    private function muatUlangKatalogInaCbg(): void
    {
        if (! config('app.demo_muat_katalog', true)) {
            $this->warn('APP_DEMO_MUAT_KATALOG=false — katalog INA-CBG tidak dimuat ulang (muat manual via inacbg:import-katalog bila perlu).');

            return;
        }

        $tabel = 'inacbg_tarifs';
        $berkas = storage_path('app/katalog/inacbg_tarif_inacbg.csv');

        if (! Schema::hasTable($tabel) || DB::table($tabel)->count() !== 0) {
            return;
        }

        if (! is_readable($berkas)) {
            $this->warn('Katalog INA-CBG kosong dan CSV lokal tidak ditemukan — jalankan inacbg:import-katalog manual.');

            return;
        }

        $this->warn('Katalog INA-CBG kosong — memuat ulang dari CSV lokal...');
        Artisan::call('inacbg:import-katalog', ['berkas' => $berkas, '--beri-sisa' => true]);
        $this->line(trim(Artisan::output()));
    }
}
