<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Radiologi\PrioritasRadiologi;
use App\Enums\Radiologi\StatusOrderRadiologi;
use App\Exceptions\OrderRadiologiException;
use App\Models\Radiologi\RadiologiOrder;
use App\Services\Radiologi\LayananRadiologi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji alur order radiologi.
 *
 * Yang diuji adalah perbedaan mencolok dibanding laboratorium: status kehamilan
 * wajib diketahui sebelum pemaparan radiasi, hasil teks wajib ada sebelum
 * ditutup, dan batas baca mengikuti prioritas.
 */
final class LayananRadiologiTest extends TestCase
{
    use RefreshDatabase;

    private LayananRadiologi $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananRadiologi;
    }

    private function order(array $atribut = []): RadiologiOrder
    {
        // array_key_exists dipakai, bukan `??`, karena operator itu menganggap
        // null sebagai "tidak ada" dan akan menyamarkan nilai null yang diuji.
        $ambil = fn (string $kunci, mixed $bawaan): mixed => array_key_exists($kunci, $atribut)
            ? $atribut[$kunci]
            : $bawaan;

        return RadiologiOrder::create([
            'episode_type' => 'pendaftaran',
            'episode_id' => 1,
            'tanggal' => $ambil('tanggal', now()->toDateTimeString()),
            'prioritas' => $ambil('prioritas', PrioritasRadiologi::Rutin),
            'status' => StatusOrderRadiologi::Draf,
            'hamil' => $ambil('hamil', false),
        ]);
    }

    private function tambahItem(RadiologiOrder $order, string $nama = 'Foto Thoraks'): void
    {
        $order->items()->create([
            'nama_pemeriksaan' => $nama,
            'ruang_id' => 'Poli Umum',
        ]);
    }

    public function test_order_draf_belum_memiliki_target_baca(): void
    {
        $order = $this->order();
        $this->tambahItem($order);

        $this->assertNull($order->target_baca);
    }

    public function test_verifikasi_menetapkan_target_baca_menurut_prioritas(): void
    {
        // Tanggal relatif (bukan hardcode) agar uji tak kedaluwarsa.
        $tanggal = now()->startOfMinute();
        $order = $this->order(['prioritas' => PrioritasRadiologi::Darurat, 'tanggal' => $tanggal->toDateTimeString()]);
        $this->tambahItem($order);

        $this->layanan->verifikasi($order);

        $this->assertSame(StatusOrderRadiologi::Diverifikasi, $order->fresh()->status);
        $this->assertSame(
            $tanggal->copy()->addHour()->format('Y-m-d H:i:s'),
            $order->fresh()->target_baca->format('Y-m-d H:i:s'),
            'Darurat harus terbaca dalam sejam.',
        );
    }

    public function test_verifikasi_rutin_memberi_jendela_24_jam(): void
    {
        $tanggal = now()->startOfMinute();
        $order = $this->order(['prioritas' => PrioritasRadiologi::Rutin, 'tanggal' => $tanggal->toDateTimeString()]);
        $this->tambahItem($order);

        $this->layanan->verifikasi($order);

        $this->assertSame(
            $tanggal->copy()->addHours(24)->format('Y-m-d H:i:s'),
            $order->fresh()->target_baca->format('Y-m-d H:i:s'),
        );
    }

    public function test_order_tanpa_item_ditolak(): void
    {
        $order = $this->order();

        $this->expectException(OrderRadiologiException::class);
        $this->expectExceptionMessage('tanpa pemeriksaan');

        $this->layanan->verifikasi($order);
    }

    public function test_kehamilan_belum_diketahui_memblokir_verifikasi(): void
    {
        $order = $this->order(['hamil' => null]);
        $this->tambahItem($order);

        $this->expectException(OrderRadiologiException::class);
        $this->expectExceptionMessage('kehamilan');

        $this->layanan->verifikasi($order);

        $this->assertSame(StatusOrderRadiologi::Draf, $order->fresh()->status);
    }

    public function test_kehamilan_diketahui_lolos(): void
    {
        $order = $this->order(['hamil' => true]);
        $this->tambahItem($order);

        $this->layanan->verifikasi($order);

        $this->assertSame(StatusOrderRadiologi::Diverifikasi, $order->fresh()->status);
    }

    public function test_order_diverifikasi_tidak_diverifikasi_ulang(): void
    {
        $order = $this->order();
        $this->tambahItem($order);
        $this->layanan->verifikasi($order);

        $this->expectException(OrderRadiologiException::class);

        $this->layanan->verifikasi($order->fresh());
    }

    public function test_hasil_kosong_tidak_dapat_ditutup(): void
    {
        $order = $this->order();
        $this->tambahItem($order);
        $this->layanan->verifikasi($order);

        $this->expectException(OrderRadiologiException::class);
        $this->expectExceptionMessage('belum diisi');

        $this->layanan->baca($order->fresh(), '', '');

        $this->assertNotSame(StatusOrderRadiologi::SelesaiDibaca, $order->fresh()->status);
    }

    public function test_hasil_tertulis_menutup_order(): void
    {
        $order = $this->order();
        $this->tambahItem($order);
        $this->layanan->verifikasi($order);

        $hasil = $this->layanan->baca($order->fresh(), 'Bayi jelas utuh', 'Fraktur tertutup');

        $this->assertFalse($hasil->kosong());
        $this->assertSame(StatusOrderRadiologi::SelesaiDibaca, $order->fresh()->status);
    }

    public function test_order_selesai_tidak_bisa_dibaca_ulang(): void
    {
        $order = $this->order();
        $this->tambahItem($order);
        $this->layanan->verifikasi($order);
        $this->layanan->baca($order->fresh(), 'Normal', 'Normal');

        $this->expectException(OrderRadiologiException::class);

        $this->layanan->baca($order->fresh(), 'Koreksi', 'Koreksi');
    }

    public function test_order_selesai_tidak_dapat_dibatalkan(): void
    {
        $order = $this->order();
        $this->tambahItem($order);
        $this->layanan->verifikasi($order);
        $this->layanan->baca($order->fresh(), 'Normal', 'Normal');

        $this->expectException(OrderRadiologiException::class);

        $this->layanan->batalkan($order->fresh(), 'Batal');
    }

    public function test_pembatalan_tanpa_keterangan_ditolak(): void
    {
        $order = $this->order();
        $this->tambahItem($order);
        $this->layanan->verifikasi($order);

        $this->expectException(OrderRadiologiException::class);
        $this->expectExceptionMessage('wajib disertai keterangan');

        $this->layanan->batalkan($order->fresh(), '   ');
    }

    public function test_pembatalan_dengan_keterangan_berhasil(): void
    {
        $order = $this->order();
        $this->tambahItem($order);
        $this->layanan->verifikasi($order);

        $this->layanan->batalkan($order->fresh(), 'Pasien menolak pemaparan');

        $this->assertSame(StatusOrderRadiologi::Dibatalkan, $order->fresh()->status);
    }

    public function test_antrean_mendahulukan_darurat(): void
    {
        $rutin = $this->order(['prioritas' => PrioritasRadiologi::Rutin]);
        $this->tambahItem($rutin, 'Rutin');

        $segera = $this->order(['prioritas' => PrioritasRadiologi::Segera]);
        $this->tambahItem($segera, 'Segera');

        // Darurat masuk paling akhir, tetapi harus naik ke antrean terdepan.
        $darurat = $this->order(['prioritas' => PrioritasRadiologi::Darurat]);
        $this->tambahItem($darurat, 'Darurat');

        $this->layanan->verifikasi($rutin->fresh());
        $this->layanan->verifikasi($segera->fresh());
        $this->layanan->verifikasi($darurat->fresh());

        $antrean = $this->layanan->antrean();

        $this->assertSame(PrioritasRadiologi::Darurat, $antrean[0]->prioritas);
        $this->assertSame(PrioritasRadiologi::Segera, $antrean[1]->prioritas);
        $this->assertSame(PrioritasRadiologi::Rutin, $antrean[2]->prioritas);
    }

    public function test_antrean_hanya_memuat_order_tunggu_baca(): void
    {
        $order = $this->order();
        $this->tambahItem($order);
        $this->layanan->verifikasi($order);

        $selesai = $this->order();
        $this->tambahItem($selesai, 'Selesai');
        $layanan = $this->layanan;
        $layanan->verifikasi($selesai);
        $layanan->baca($selesai->fresh(), 'Normal', 'Normal');

        $antrean = $this->layanan->antrean();

        $this->assertCount(1, $antrean);
        $this->assertSame($order->id, $antrean[0]->id);
    }

    public function test_scope_terlambat_menemukan_order_melewati_target(): void
    {
        $order = $this->order(['prioritas' => PrioritasRadiologi::Darurat]);
        $this->tambahItem($order);
        $this->layanan->verifikasi($order);

        // Targetnya sejam dari sekarang, jadi belum terlambat.
        $this->assertCount(0, RadiologiOrder::terlambat()->get());

        // Geser target ke masa lalu untuk meniru order yang tertahan.
        $order->update(['target_baca' => now()->subHour()]);

        $this->assertCount(1, RadiologiOrder::terlambat()->get());
    }
}
