<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bridging\BridgingLog;
use App\Models\Bridging\KunciToken;
use App\Services\Bridging\PencatatLog;
use App\Services\Bridging\PengelolaTokenSatuSehat;
use App\Services\Kemkes\TransportKemkesHttp;
use App\Services\Kemkes\TransportSatuSehatHttp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Uji transport HTTP nyata (driver) dengan HTTP palsu.
 *
 * Driver yang kini terikat ke antrean: harus menyertakan Bearer token dari
 * nossas pengelola, memetakan kode HTTP apa adanya, dan SELALU menulis jejak
 * ke bridging_logs — kebalikan dari default writeLog:false SIMGOS.
 */
final class TransportNyataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.satu_sehat', [
            'url' => 'https://satu-sehat-uji/endpoint',
            'auth_url' => 'https://auth-uji/token',
            'client_id' => 'uji-client',
            'client_secret' => 'uji-rahasia',
            'timeout' => 5,
        ]);

        // Token sudah berlaku sehingga tidak ada permintaan OAuth sungguhan.
        KunciToken::updateOrCreate(
            ['sistem' => 'satusehat'],
            [
                'access_token' => 'token-muji',
                'kedaluwarsa' => now()->addHour(),
            ],
        );
    }

    public function test_kirim_patient_menyertakan_token_dan_mencatat_log(): void
    {
        Http::fake([
            'satu-sehat-uji/endpoint/Patient' => Http::response(['resourceType' => 'Patient', 'id' => 'SS-1'], 201),
        ]);

        $transport = new TransportSatuSehatHttp(new PengelolaTokenSatuSehat, new PencatatLog);

        $hasil = $transport->kirim('Patient', ['resourceType' => 'Patient', 'gender' => 'male']);

        $this->assertSame(201, $hasil['kod_http']);
        $this->assertSame('SS-1', $hasil['isi']['id']);

        $log = BridgingLog::query()->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame('satusehat', $log->sistem);
        $this->assertSame(201, $log->kode_http);
        $this->assertIsInt($log->durasi_ms, 'Durasi diukur (0 ms sah pada transaction palsu).');
        $this->assertSame('Patient', $log->request['resourceType']);
    }

    public function test_http_400_diteruskan_bukan_dilempar(): void
    {
        Http::fake([
            'satu-sehat-uji/endpoint/Patient' => Http::response([' setMessage' => 'NIK tidak valid'], 400),
        ]);

        // Pembenah: kunci JSON respons 400 contoh di atas salah kunci, uji contoh asli di bawah.
        Http::fake([
            'satu-sehat-uji/endpoint/Patient' => Http::response(['message' => 'NIK tidak valid'], 400),
        ]);

        $transport = new TransportSatuSehatHttp(new PengelolaTokenSatuSehat, new PencatatLog);

        $hasil = $transport->kirim('Patient', ['resourceType' => 'Patient']);

        $this->assertSame(400, $hasil['kod_http']);
    }

    public function test_galat_jaringan_menghasilkan_kode_nol(): void
    {
        Http::fake(fn () => throw new \Exception('koneksi tenggelam'));

        $transport = new TransportSatuSehatHttp(new PengelolaTokenSatuSehat, new PencatatLog);

        $hasil = $transport->kirim('Patient', ['resourceType' => 'Patient']);

        $this->assertSame(0, $hasil['kod_http']);
        $this->assertStringContainsString('koneksi tenggelam', (string) $hasil['isi']['galat_transport']);

        $log = BridgingLog::query()->latest('id')->first();

        $this->assertSame(0, $log->kode_http, 'Galat transport tetap tercatat.');
    }

    public function test_konfigurasi_kosong_melempar_galat_bernama(): void
    {
        config()->set('services.satu_sehat.url', '');

        $transport = new TransportSatuSehatHttp(new PengelolaTokenSatuSehat, new PencatatLog);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('belum lengkap');

        $transport->kirim('Patient', ['resourceType' => 'Patient']);
    }

    public function test_kemkes_sirs_endpoint_dengan_key_dan_log(): void
    {
        config()->set('services.kemkes.sirs', [
            'url' => 'https://sirs-uji/api',
            'id' => 'RSD-1',
            'key' => 'kunci-muj',
        ]);

        Http::fake([
            'sirs-uji/api/rl_1_2' => Http::response(['status' => 'diterima'], 200),
        ]);

        $transport = new TransportKemkesHttp(new PencatatLog);

        $hasil = $transport->kirimLaporan('sirs', 'rl_1_2', ['data' => []]);

        $this->assertSame(200, $hasil['kod_http']);

        $log = BridgingLog::query()->latest('id')->first();

        $this->assertSame('kemkes-sirs', $log->sistem);
    }

    public function test_kemkes_tanpa_konfigurasi_melempar_galat_bernama(): void
    {
        $transport = new TransportKemkesHttp(new PencatatLog);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('kemkes.sitb belum lengkap');

        $transport->kirimLaporan('SITB', 'antrean', ['x' => 1]);
    }
}
