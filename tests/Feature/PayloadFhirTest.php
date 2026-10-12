<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Kemkes\KemkesSinkron;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Services\Kemkes\LayananSinkronSatuSehat;
use App\Services\Kemkes\PenghimpunAntreanSatuSehat;
use App\Services\Kemkes\SintesisFhir;
use App\Services\Kemkes\TransportSatuSehat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji payload FHIR + penghimpun antrean Satu Sehat.
 *
 * Aturan yang dikunci: pasien terkirim dulu; encounter yang referensi
 *nya belum terpecah tetap menunggu (tidak pernah terkirim dengan
 * referensi kosong); ketika pasien selesai, encounter berangkat
 * menyebut `Patient/<ref_id>` sungguhan.
 */
final class PayloadFhirTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array{resource: string, payload: array<string, mixed>}> */
    private array $log = [];

    private int $kodeHttp = 201;

    private LayananSinkronSatuSehat $mesin;

    private PenghimpunAntreanSatuSehat $penghimpun;

    private SintesisFhir $sintesis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->log = [];

        $log = &$this->log;
        $kode = &$this->kodeHttp;

        $transport = new class($log, fn (): int => $this->kodeHttp) implements TransportSatuSehat
        {
            private int $urut = 0;

            public function __construct(
                /** @var list<array<string, mixed>> */
                private array &$log,
                private \Closure $kode,
            ) {}

            public function kirim(string $resource, array $payload): array
            {
                $this->log[] = ['resource' => $resource, 'payload' => $payload];

                return [
                    'kod_http' => ($this->kode)(),
                    'isi' => ['id' => 'SS-'.strtolower($resource).'-'.(++$this->urut)],
                ];
            }
        };

        $this->mesin = new LayananSinkronSatuSehat($transport);
        $this->sintesis = new SintesisFhir;
        $this->penghimpun = new PenghimpunAntreanSatuSehat($this->mesin, $this->sintesis);
    }

    private function pasien(): Pasien
    {
        return Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Berina FHIR',
            'kewarganegaraan' => 'WNI',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => today()->subYears(30),
            'nik' => '3374010000000002',
        ]);
    }

    private function kunjungan(Pasien $pasien): Pendaftaran
    {
        return Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
            'final_hasil' => true,
        ]);
    }

    public function test_payload_pasien_memakai_sistem_nik_dan_gender(): void
    {
        $payload = $this->sintesis->pasien($this->pasien());

        $this->assertSame('Patient', $payload['resourceType']);
        $this->assertSame('female', $payload['gender']);
        $this->assertCount(2, $payload['identifier']);
        $this->assertSame(SintesisFhir::SISTEM_NIK, $payload['identifier'][0]['system']);
        $this->assertSame(SintesisFhir::SISTEM_RM, $payload['identifier'][1]['system']);
    }

    public function test_encounter_tanpa_ref_pasien_tetap_menunggu(): void
    {
        $pasien = $this->pasien();
        $pendaftaran = $this->kunjungan($pasien);

        $this->penghimpun->antriPasien($pasien);
        $encounter = $this->penghimpun->antriKunjungan($pendaftaran);

        // Perantara belum memenangkan pengiriman pasien: kirim encounter
        // harus menolak dengan halus, tanpa mencoba.
        $hasil = $this->mesin->kirim($encounter);

        $this->assertSame(KemkesSinkron::STATUS_MENUNGGU, $hasil->status_request);
        $this->assertSame(0, $hasil->fresh()->percobaan);
        $this->assertSame(0, count($this->log));
    }

    public function test_encounter_mengenali_pasien_setelah_pemegang_selesai(): void
    {
        $pasien = $this->pasien();
        $pendaftaran = $this->kunjungan($pasien);

        $pasienQueue = $this->penghimpun->antriPasien($pasien);
        $encounter = $this->penghimpun->antriKunjungan($pendaftaran);

        $pasienHasil = $this->mesin->kirim($pasienQueue);
        $this->assertSame(KemkesSinkron::STATUS_SELESAI, $pasienHasil->status_request);

        $hasil = $this->mesin->kirim($encounter->fresh());

        $this->assertSame(KemkesSinkron::STATUS_SELESAI, $hasil->status_request);
        $this->assertSame(2, count($this->log), 'Patient lalu Encounter.');

        $payloadEncounter = $this->log[1]['payload'];
        $this->assertSame(
            'Patient/'.$pasienHasil->ref_id,
            $payloadEncounter['subject']['reference'],
        );
        $this->assertSame('finished', $payloadEncounter['status']);
        $this->assertSame(SintesisFhir::SISTEM_ENCOUNTER, $payloadEncounter['identifier'][0]['system']);
    }

    public function test_kesalahan_kondisi_encounter_tanpa_poin_kunjungan(): void
    {
        $pasien = $this->pasien();
        $pendaftaran = $this->kunjungan($pasien);

        $payload = $this->sintesis->kunjungan($pendaftaran, null);

        $this->assertStringStartsWith('PATIENT-REF:pasien:', $payload['subject']['reference']);
    }
}
