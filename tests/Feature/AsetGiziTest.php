<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Aset\Aset;
use App\Models\Module\Gizi\MenuMakan;
use App\Services\Aset\LayananAset;
use App\Services\Gizi\LayananPesanGizi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Uji modul aset & gizi.
 *
 * Mencakup pencatatan perpindahan aset, hitungan depresiasi garis lurus
 * 5% per tahun, pemilihan menu gizi otomatis berdasarkan nama hari, serta
 * pesanan tanpa menu yang tetap tersimpan dengan menu kosong.
 */
final class AsetGiziTest extends TestCase
{
    use RefreshDatabase;

    private function buatAset(array $atribut = []): Aset
    {
        return Aset::create($atribut + [
            'nomor' => 'AST-'.random_int(1, 999999),
            'nama' => 'Kasur Uji',
            'kategori' => 'furnitur',
            'harga_beli' => 100000,
        ]);
    }

    private function namaHari(string $tanggal): string
    {
        $haris = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

        return $haris[Carbon::parse($tanggal)->dayOfWeekIso - 1];
    }

    public function test_aset_pindah_tersimpan(): void
    {
        $aset = $this->buatAset();

        $pindah = app(LayananAset::class)->pindah($aset, 'Ruang Rawat Barat', 'pindahan rutin', '2026-10-13');

        $this->assertDatabaseHas('akun_aset_pindahs', [
            'aset_id' => $aset->id,
            'lokasi_baru' => 'Ruang Rawat Barat',
            'tanggal' => '2026-10-13',
            'catatan' => 'pindahan rutin',
        ]);

        $this->assertSame('Ruang Rawat Barat', $pindah->lokasi_baru);
        $this->assertTrue($aset->pindahs()->whereKey($pindah->id)->exists());
        $this->assertSame('Ruang Rawat Barat', $aset->refresh()->lokasi);
    }

    public function test_nilai_sekarang_depresiasi_umur_lima_tahun(): void
    {
        $aset = $this->buatAset(['harga_beli' => 100000, 'umur_tahun' => 5]);

        $nilai = app(LayananAset::class)->nilaiSekarang($aset);

        $this->assertSame(75000.0, $nilai);
    }

    public function test_opname_menyelaraskan_kondisi_aset(): void
    {
        $aset = $this->buatAset();

        $opname = app(LayananAset::class)->opname($aset, [
            'tanggal' => '2026-10-15',
            'fisik_ada' => true,
            'kondisi' => 'rusak_ringan',
            'petugas' => 'Petugas Gudang',
        ]);

        $this->assertDatabaseHas('akun_aset_opnames', [
            'aset_id' => $aset->id,
            'kondisi' => 'rusak_ringan',
            'petugas' => 'Petugas Gudang',
        ]);
        $this->assertSame('rusak_ringan', $aset->refresh()->kondisi);
        $this->assertTrue($aset->opnames()->whereKey($opname->id)->exists());
    }

    public function test_opname_fisik_tidak_ada_menjadi_hilang(): void
    {
        $aset = $this->buatAset();

        app(LayananAset::class)->opname($aset, ['fisik_ada' => false]);

        $this->assertSame('hilang', $aset->refresh()->kondisi);
        $this->assertDatabaseHas('akun_aset_opnames', [
            'aset_id' => $aset->id,
            'fisik_ada' => false,
            'kondisi' => 'hilang',
        ]);
    }

    public function test_opname_kondisi_tak_dikenal_ditolak(): void
    {
        $aset = $this->buatAset();

        $this->expectException(\RuntimeException::class);

        app(LayananAset::class)->opname($aset, ['kondisi' => 'lenyap']);
    }

    public function test_pesan_gizi_menu_dipilih_otomatis_dari_hari_tanggal_pesan(): void
    {
        $layanan = app(LayananPesanGizi::class);
        $tanggal = Carbon::today()->toDateString();
        $hariKini = $this->namaHari($tanggal);

        $menu = MenuMakan::create([
            'nama' => 'Nasi Ayam Kuah',
            'hari' => $hariKini,
            'jenis' => 'pokok',
            'harga' => 15000,
        ]);

        MenuMakan::create([
            'nama' => 'Menu Beda Hari',
            'hari' => $this->namaHari(Carbon::tomorrow()->toDateString()),
            'jenis' => 'pokok',
            'harga' => 15000,
        ]);

        $pesan = $layanan->pesan([
            'pasien' => 'Siti Aminah',
            'tanggal' => $tanggal,
        ]);

        $this->assertSame($menu->id, $pesan->menu_id);
        $this->assertSame($hariKini, $pesan->menu->hari);
    }

    public function test_pesan_tanpa_menu_pada_hari_tanpa_menu_tetap_tersimpan(): void
    {
        $layanan = app(LayananPesanGizi::class);

        MenuMakan::create([
            'nama' => 'Menu Senin',
            'hari' => 'senin',
            'jenis' => 'pokok',
            'harga' => 12000,
        ]);

        $tanggal = Carbon::today()->toDateString();
        if ($this->namaHari($tanggal) === 'senin') {
            $tanggal = Carbon::tomorrow()->toDateString();
        }

        $pesan = $layanan->pesan([
            'pasien' => 'Budi Santoso',
            'label' => 'diet lunak',
            'tanggal' => $tanggal,
        ]);

        $this->assertNull($pesan->menu_id);
        $this->assertDatabaseHas('gizi_pesan_makans', [
            'pasien' => 'Budi Santoso',
            'label' => 'diet lunak',
            'menu_id' => null,
        ]);
    }

    public function test_menu_pakai_harga_default_nol_dan_pesan_pakai_jumlah_default(): void
    {
        $layanan = app(LayananPesanGizi::class);

        $menu = MenuMakan::create([
            'nama' => 'Bubur Ayam',
            'hari' => 'senin',
            'jenis' => 'pokok',
        ]);

        $pesanan = $layanan->pesan([
            'tanggal' => Carbon::today()->toDateString(),
            'menu_id' => $menu->id,
        ]);

        $this->assertSame(0.0, (float) $menu->harga);
        $this->assertSame(1, (int) $pesanan->jumlah);
        $this->assertDatabaseHas('gizi_pesan_makans', ['menu_id' => $menu->id, 'jumlah' => 1]);
    }
}
