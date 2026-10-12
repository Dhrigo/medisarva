<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Audit kesiapan bridging: mana sistem yang kredensialnya sudah diisi,
 * mana yang belum. Alarm aman: antrean tidak akan mengirim bila konfigurasi
 * kosong (driver melempar galat bernama), jadi perintah ini antara peta dan
 * para penginputan kredensial.
 */
final class BridgingCekSiaga extends Command
{
    protected $signature = 'bridging:cek-siaga';

    protected $description = 'Peta kesiapan kredensial bridging (Satu Sehat, Kemenkes, BPJS, iDRG, LIS)';

    // / @return int
    public function handle(): int
    {
        $baris = [];
        $baris[] = $this->cek('Satu Sehat', $this->siapSatuSehat());
        $baris[] = $this->cek('Kemenkes SIRS/SIRANAP/SITB/SISRUTE/RSOnline', $this->siapKemkes());
        $baris[] = $this->cek('BPJS VClaim (config .env)', $this->siapBpjsConfig());
        $baris[] = $this->cek('BPJS VClaim (tabel set_bpjs)', $this->siapBpjsTabel());
        $baris[] = $this->cek('iDRG / E-Klaim', $this->siapInacbg());
        $baris[] = $this->cek('LIS (vendor aktif)', $this->siapLis());

        $this->table(['Sistem', 'Status', 'Catatan'], $baris);

        $semuaSiap = collect($baris)->every(fn ($b) => str_contains($b[1], 'SIAP'));

        $this->line($semuaSiap
            ? '<fg=green>Seluruh siaga — antrean bridge bisa berangkat.</>'
            : '<fg=yellow>Belum siaga: isi nilai .env / tabel pada catatan di atas.</>');

        return $semuaSiap ? self::SUCCESS : self::FAILURE;
    }

    private function cek(string $nama, array $kondisi): array
    {
        $dipenuhi = $kondisi['dipenuhi'];
        $menunggu = $kondisi['menunggu'] ?? [];

        return [
            $nama,
            $dipenuhi ? '<fg=green>SIAP</>' : '<fg=red>MENUNGGU</>',
            $dipenuhi ? ($kondisi['catatan'] ?? 'kredensial lengkap') : 'isi: '.implode(', ', $menunggu),
        ];
    }

    private function siapSatuSehat(): array
    {
        $kosong = [];
        foreach (['url', 'auth_url', 'client_id', 'client_secret'] as $kunci) {
            if (blank(config("services.satu_sehat.$kunci"))) {
                $kosong[] = 'SATU_SEHAT_'.strtoupper($kunci);
            }
        }

        return ['dipenuhi' => $kosong === [], 'menunggu' => $kosong];
    }

    private function siapKemkes(): array
    {
        $sistem = ['sirs', 'siranap', 'sitb', 'sisrute', 'rsonline'];
        $siap = [];
        $menunggu = [];

        foreach ($sistem as $kunci) {
            $isi = config("services.kemkes.$kunci");

            if (is_array($isi) && filled($isi['url'] ?? null) && filled($isi['id'] ?? null) && filled($isi['key'] ?? null)) {
                $siap[] = $kunci;
            } else {
                $menunggu[] = strtoupper("KEMKES_$kunci");
            }
        }

        return [
            'dipenuhi' => $siap !== [],
            'menunggu' => $menunggu,
            'catatan' => 'aktif: '.implode(',', $siap),
        ];
    }

    private function siapBpjsConfig(): array
    {
        $kosong = [];

        foreach (['url' => 'BPJS_VCLAIM_URL', 'id' => 'BPJS_CONSID', 'key' => 'BPJS_SECRET', 'user_key' => 'BPJS_USER_KEY'] as $kunciConfig => $kunciEnv) {
            if (blank(config("services.bpjs.$kunciConfig"))) {
                $kosong[] = $kunciEnv;
            }
        }

        return ['dipenuhi' => $kosong === [], 'menunggu' => $kosong];
    }

    private function siapBpjsTabel(): array
    {
        $baris = DB::table('set_bpjs')->whereNotNull('CONSID')->where('CONSID', '<>', '')->latest('id')->first();
        $siap = $baris !== null && filled($baris->CONSID) && filled($baris->USER_KEY ?? null);

        return [
            'dipenuhi' => $siap,
            'catatan' => $siap ? 'kredensial tabel tersimpan' : 'tabel set_bpjs belum berisi CONSID dan USER_KEY',
        ];
    }

    private function siapInacbg(): array
    {
        $kosong = [];

        foreach (['INACBG_URL', 'INACBG_KEY'] as $kunci) {
            if (blank(config('services.inacbg.'.strtolower(explode('_', $kunci)[1])))) {
                $kosong[] = $kunci;
            }
        }

        if (count($kosong) === 0 && strlen((string) config('services.inacbg.kunci_hex')) !== 64) {
            $kosong[] = 'INACBG_KEY (64 hex)';
        }

        return ['dipenuhi' => $kosong === [], 'menunggu' => $kosong];
    }

    private function siapLis(): array
    {
        $aktif = DB::table('lis_vendors')->where('aktif', true)->count();

        return [
            'dipenuhi' => $aktif > 0,
            'catatan' => "$aktif vendor aktif",
        ];
    }
}
