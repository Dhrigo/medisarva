<?php

use App\Http\Controllers\Bedah\Operasi_Controller;
use App\Http\Controllers\Billing\Billing_Controller;
use App\Http\Controllers\Bpjs\Sep_Controller;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Demo\Webhook_Reset_Controller;
use App\Http\Controllers\Depo\Depo_Controller;
use App\Http\Controllers\Forensik\Visum_Controller;
use App\Http\Controllers\Gudang\GudangBarang_Controller;
use App\Http\Controllers\Gudang\Opname_Controller;
use App\Http\Controllers\Hd\Hd_Controller;
use App\Http\Controllers\Icu\Icu_Controller;
use App\Http\Controllers\Laporan\Bor_Controller;
use App\Http\Controllers\Master\Frekuensi_Controller;
use App\Http\Controllers\Master\GroupLab_Controller;
use App\Http\Controllers\Master\Metadata_Controller;
use App\Http\Controllers\Master\Paket_Controller;
use App\Http\Controllers\Master\Penjamin_Master_Controller;
use App\Http\Controllers\Master\Subspesialis_Controller as SubspesialisMapping_Controller;
use App\Http\Controllers\Master\Tarif_Controller;
use App\Http\Controllers\Module\Akuntansi\Jurnal_Controller;
use App\Http\Controllers\Module\Anjungan\Aksi_Controller;
use App\Http\Controllers\Module\Antrian\Antrian_Controller;
use App\Http\Controllers\Module\Antrian\Monitor_Controller;
use App\Http\Controllers\Module\Apotek\Apotek_Controller;
use App\Http\Controllers\Module\Apotek\Resep_Controller;
use App\Http\Controllers\Module\Apotek\Stok_Apotek_Controller;
use App\Http\Controllers\Module\Aset\Aset_Controller;
use App\Http\Controllers\Module\Gizi\Pesan_Controller;
use App\Http\Controllers\Module\Gudang\Daftar_Permintaan_Barang_Controller;
use App\Http\Controllers\Module\Gudang\Data_Barang_Keluar_Controller;
use App\Http\Controllers\Module\Gudang\Pengeluaran_Barang_Controller;
use App\Http\Controllers\Module\Gudang\Permintaan_Barang_Controller;
use App\Http\Controllers\Module\Gudang\Stok_Barang_Controller;
use App\Http\Controllers\Module\Gudang\Stok_Inventaris_Controller;
use App\Http\Controllers\Module\Gudang\Stok_Inventaris_Klinik_Controller;
use App\Http\Controllers\Module\Gudang\Stok_Obat_Klinik_Controller;
use App\Http\Controllers\Module\Integrasi\Jejak_Bridging_Controller;
use App\Http\Controllers\Module\Kasir\Kasir_Controller;
use App\Http\Controllers\Module\Keselamatan\Audit_Bundle_Controller;
use App\Http\Controllers\Module\Laporan\Laporan_Controller;
use App\Http\Controllers\Module\Laporan\Laporan_Gudang_Obat_Controller;
use App\Http\Controllers\Module\Laporan\Laporan_Keuangan_Controller;
use App\Http\Controllers\Module\Master\Data\Gudang\Daftar_Barang_Controller;
use App\Http\Controllers\Module\Master\Data\Gudang\Daftar_Harga_Jual_Controller;
use App\Http\Controllers\Module\Master\Data\Gudang\Daftar_Harga_Jual_Klinik_Controller;
use App\Http\Controllers\Module\Master\Data\Gudang\Kategori_Barang_Controller;
use App\Http\Controllers\Module\Master\Data\Gudang\Satuan_Barang_Controller;
use App\Http\Controllers\Module\Master\Data\Gudang\Setting_Harga_Jual_Controller;
use App\Http\Controllers\Module\Master\Data\Gudang\Setting_Harga_Jual_Utama_Controller;
use App\Http\Controllers\Module\Master\Data\Gudang\Supplier_Controller;
// use App\Http\Controllers\Module\Master\Data\Gudang\Kategori_Inventaris_Controller;
// use App\Http\Controllers\Module\Master\Data\Gudang\Kategori_Obat_Controller;
use App\Http\Controllers\Module\Master\Data\Manajemen\Posker_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Alergi_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Htt_Pemeriksaan_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Htt_Subpemeriksaan_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Icd10_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Icd9_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Instruksi_Obat_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Jenis_Diet_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Kategori_Tindakan_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Laboratorium_Bidang_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Laboratorium_Sub_Bidang_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Makanan_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Penggunaan_Obat_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Poli_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Radiologi_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Sarana_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Spesialis_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Subspesialis_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Tindakan_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Agama_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Asuransi_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Bahasa_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Bangsa_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Bank_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Goldar_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Kelamin_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Loket_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Pekerjaan_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Pendidikan_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Penjamin_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Pernikahan_Controller;
use App\Http\Controllers\Module\Master\Data\Umum\Suku_Controller;
use App\Http\Controllers\Module\Monitor\LoketController;
use App\Http\Controllers\Module\Pasien\PasienController;
use App\Http\Controllers\Module\Payroll\Payroll_Controller;
use App\Http\Controllers\Module\Pelayanan\Pelayanan_Permintaan_Controller;
use App\Http\Controllers\Module\Pelayanan\Pelayanan_Rujukan_Bidan_Controller;
use App\Http\Controllers\Module\Pelayanan\Pelayanan_Rujukan_Controller;
use App\Http\Controllers\Module\Pelayanan\Pelayanan_So_Perawat_Controller;
use App\Http\Controllers\Module\Pelayanan\Pelayanan_Soap_Bidan_Controller;
use App\Http\Controllers\Module\Pelayanan\Pelayanan_Soap_Dokter_Controller;
use App\Http\Controllers\Module\Pelayanan\PelayananController;
use App\Http\Controllers\Module\PelayananPenunjang\Laboratorium_Controller;
use App\Http\Controllers\Module\PelayananPenunjang\MasterParameterLab_Controller;
use App\Http\Controllers\Module\PelayananPenunjang\OrderRadiologi_Controller;
use App\Http\Controllers\Module\PelayananPenunjang\Pelayanan_Radiologi_Controller;
use App\Http\Controllers\Module\Pembelian\Pembelian_Controller;
use App\Http\Controllers\Module\Pendaftaran\Pendaftaran_Controller;
use App\Http\Controllers\Module\Pendaftaran\Pendaftaran_online_Controller;
use App\Http\Controllers\Module\SDM\Dokter_Controller;
use App\Http\Controllers\Module\SDM\Perawat_Controller;
use App\Http\Controllers\Module\SDM\Staff_Controller;
use App\Http\Controllers\Obstetri\Persalinan_Controller;
use App\Http\Controllers\Operasional\Ambulance_Controller;
use App\Http\Controllers\Operasional\BankDarah_Controller;
use App\Http\Controllers\Operasional\Cssd_Controller;
use App\Http\Controllers\Operasional\Jenazah_Controller;
use App\Http\Controllers\Operasional\Laundry_Controller;
use App\Http\Controllers\Operasional\LayananKhusus_Controller;
use App\Http\Controllers\Pelayanan\Cppt_Controller;
use App\Http\Controllers\Pelayanan\Penilaian_Controller;
use App\Http\Controllers\Pelayanan\Surat_Controller;
use App\Http\Controllers\Pembayaran\Berkas_Klaim_Controller;
use App\Http\Controllers\Pembayaran\Dana_Controller;
use App\Http\Controllers\Pembayaran\Grouping_Controller;
use App\Http\Controllers\Pembayaran\PemantauSatuSehat_Controller;
use App\Http\Controllers\Pembayaran\Tagihan_Controller;
use App\Http\Controllers\Penelitian\Penelitian_Controller;
use App\Http\Controllers\Prog\Gizi_Controller;
use App\Http\Controllers\Prog\Imunisasi_Controller;
use App\Http\Controllers\Prog\Kb_Controller;
use App\Http\Controllers\Prog\Kesling_Controller;
use App\Http\Controllers\Prog\Kia_Controller;
use App\Http\Controllers\Prog\PisPk_Controller;
use App\Http\Controllers\Prog\Spm_Controller;
use App\Http\Controllers\Prog\Surveilans_Controller;
use App\Http\Controllers\Radio\Radioterapi_Controller;
use App\Http\Controllers\RawatInap\Mutasi_Controller;
use App\Http\Controllers\RawatInap\Rekonsiliasi_Controller;
use App\Http\Controllers\RawatInap\TarifKamar_Controller;
use App\Http\Controllers\RawatInap\TempatTidur_Controller;
use App\Http\Controllers\Residensi\Residensi_Controller;
use App\Http\Controllers\Sdm\Lisensi_Controller;
use App\Http\Controllers\Sirs\Sirs_Controller;
use App\Http\Controllers\TestPdfController;
use App\Http\Controllers\Transplantasi\Transplantasi_Controller;
use App\Http\Controllers\Triase\Triase_Controller;
use App\Http\Controllers\Visite\Visite_Controller;
use Illuminate\Support\Facades\Route;

// SDM
Route::middleware(['auth'])->prefix('sdm')->as('sdm.')->group(function () {

    // Lisensi tenaga medis: STR/SIP/SP/SIK (N-60).
    Route::get('/lisensi', [Lisensi_Controller::class, 'index'])->name('lisensi.index');
    Route::post('/lisensi', [Lisensi_Controller::class, 'store'])->name('lisensi.store');

    // Payroll & absensi (modul baru).
    Route::get('/payroll', [Payroll_Controller::class, 'index'])->name('payroll.index');
    Route::post('/payroll', [Payroll_Controller::class, 'store'])->name('payroll.store');
    Route::post('/payroll/absensi', [Payroll_Controller::class, 'absensi'])->name('payroll.absensi');
    Route::post('/payroll/{periode}/tutup', [Payroll_Controller::class, 'tutup'])->name('payroll.tutup');
    Route::post('/payroll/cuti', [Payroll_Controller::class, 'cutiStore'])->name('payroll.cuti');

    // Dokter
    Route::get('/dokter', [Dokter_Controller::class, 'index'])->name('dokter.index');
    Route::post('/dokter', [Dokter_Controller::class, 'store'])->name('dokter.store');
    Route::put('/dokter/{dokter}', [Dokter_Controller::class, 'update'])->name('dokter.update');
    Route::delete('/dokter/{dokter}', [Dokter_Controller::class, 'destroy'])->name('dokter.destroy');

    // Perawat
    Route::get('/perawat', [Perawat_Controller::class, 'index'])->name('perawat.index');
    Route::post('/perawat', [Perawat_Controller::class, 'store'])->name('perawat.store');
    Route::put('/perawat/{perawat}', [Perawat_Controller::class, 'update'])->name('perawat.update');
    Route::delete('/perawat/{perawat}', [Perawat_Controller::class, 'destroy'])->name('perawat.destroy');
    // Perawat - verifikasi
    Route::post('/perawat/verifikasi', [Perawat_Controller::class, 'verifikasi'])->name('perawat.verifikasi');

    // Dokter - verifikasi
    Route::post('/dokter/verifikasi', [Dokter_Controller::class, 'verifikasi'])->name('dokter.verifikasi');
    // Dokter - jadwal
    Route::post('/dokter/jadwal', [Dokter_Controller::class, 'jadwal'])->name('dokter.jadwal');
    Route::delete('/dokter/jadwal', [Dokter_Controller::class, 'hapusJadwal'])->name('dokter.jadwal.hapus');

    // Staff
    Route::get('/staff', [Staff_Controller::class, 'index'])->name('staff.index');
    Route::post('/staff', [Staff_Controller::class, 'store'])->name('staff.store');
    Route::put('/staff/{staff}', [Staff_Controller::class, 'update'])->name('staff.update');
    Route::delete('/staff/{staff}', [Staff_Controller::class, 'destroy'])->name('staff.destroy');

    // Staff wilayah endpoints
    Route::get('/staff/kabupaten/{provinceId}', [Staff_Controller::class, 'getKabupaten'])->name('staff.kabupaten');
    Route::get('/staff/kecamatan/{cityId}', [Staff_Controller::class, 'getKecamatan'])->name('staff.kecamatan');
    Route::get('/staff/desa/{districtId}', [Staff_Controller::class, 'getDesa'])->name('staff.desa');
});

// Modul internal lepas (akuntansi, anjungan, aset, gizi) — URL top-level
// sesuai tautan sidebar & halaman (bukan di bawah prefix /sdm).
Route::middleware(['auth'])->group(function () {
    // Akuntansi sederhana (COA + jurnal umum).
    Route::get('/akuntansi/jurnal', [Jurnal_Controller::class, 'index'])->name('akuntansi.jurnal.index');
    Route::post('/akuntansi/jurnal', [Jurnal_Controller::class, 'store'])->name('akuntansi.jurnal.store');

    // Anjungan mandiri (kios antrean).
    Route::get('/anjungan', [Aksi_Controller::class, 'index'])->name('anjungan.index');
    Route::post('/anjungan', [Aksi_Controller::class, 'store'])->name('anjungan.store');
    Route::post('/anjungan/checkin', [Aksi_Controller::class, 'checkin'])->name('anjungan.checkin');
    Route::post('/anjungan/berikutnya', [Aksi_Controller::class, 'berikutnya'])->name('anjungan.berikutnya');
    Route::get('/anjungan/{aksi}/posisi', [Aksi_Controller::class, 'posisi'])->name('anjungan.posisi');
    Route::post('/anjungan/{aksi}/panggil', [Aksi_Controller::class, 'panggil'])->name('anjungan.panggil');
    Route::post('/anjungan/{aksi}/batal', [Aksi_Controller::class, 'batal'])->name('anjungan.batal');
    Route::post('/anjungan/{aksi}/selesai', [Aksi_Controller::class, 'selesai'])->name('anjungan.selesai');
    Route::post('/anjungan/setting', [Aksi_Controller::class, 'settingsUpdate'])->name('anjungan.setting');

    // Aset & gizi.
    Route::get('/aset', [Aset_Controller::class, 'index'])->name('aset.index');
    Route::post('/aset', [Aset_Controller::class, 'store'])->name('aset.store');
    Route::post('/aset/{aset}/pindah', [Aset_Controller::class, 'pindah'])->name('aset.pindah');
    Route::post('/aset/{aset}/opname', [Aset_Controller::class, 'opname'])->name('aset.opname');

    Route::get('/gizi', [Pesan_Controller::class, 'index'])->name('gizi.index');
    Route::post('/gizi', [Pesan_Controller::class, 'store'])->name('gizi.store');
});

// Datamaster

Route::middleware(['auth'])->prefix('datamaster')->as('datamaster.')->group(function () {

    // Grup untuk data umum
    Route::prefix('umum')->as('umum.')->group(function () {
        Route::get('/agama', [Agama_Controller::class, 'index'])->name('agama.index');
        Route::post('/agama', [Agama_Controller::class, 'store'])->name('agama.store');
        Route::put('/agama/{agama}', [Agama_Controller::class, 'update'])->name('agama.update');
        Route::delete('/agama/{agama}', [Agama_Controller::class, 'destroy'])->name('agama.destroy');

        Route::get('/golongan-darah', [Goldar_Controller::class, 'index'])->name('golongan-darah.index');
        Route::post('/golongan-darah', [Goldar_Controller::class, 'store'])->name('golongan-darah.store');
        Route::put('/golongan-darah/{goldar}', [Goldar_Controller::class, 'update'])->name('golongan-darah.update');
        Route::delete('/golongan-darah/{goldar}', [Goldar_Controller::class, 'destroy'])->name('golongan-darah.destroy');

        Route::get('/asuransi', [Asuransi_Controller::class, 'index'])->name('asuransi.index');
        Route::post('/asuransi', [Asuransi_Controller::class, 'store'])->name('asuransi.store');
        Route::put('/asuransi/{asuransi}', [Asuransi_Controller::class, 'update'])->name('asuransi.update');
        Route::delete('/asuransi/{asuransi}', [Asuransi_Controller::class, 'destroy'])->name('asuransi.destroy');

        Route::get('/bahasa', [Bahasa_Controller::class, 'index'])->name('bahasa.index');
        Route::post('/bahasa', [Bahasa_Controller::class, 'store'])->name('bahasa.store');
        Route::put('/bahasa/{bahasa}', [Bahasa_Controller::class, 'update'])->name('bahasa.update');
        Route::delete('/bahasa/{bahasa}', [Bahasa_Controller::class, 'destroy'])->name('bahasa.destroy');

        Route::get('/bangsa', [Bangsa_Controller::class, 'index'])->name('bangsa.index');
        Route::post('/bangsa', [Bangsa_Controller::class, 'store'])->name('bangsa.store');
        Route::put('/bangsa/{bangsa}', [Bangsa_Controller::class, 'update'])->name('bangsa.update');
        Route::delete('/bangsa/{bangsa}', [Bangsa_Controller::class, 'destroy'])->name('bangsa.destroy');

        Route::get('/bank', [Bank_Controller::class, 'index'])->name('bank.index');
        Route::post('/bank', [Bank_Controller::class, 'store'])->name('bank.store');
        Route::put('/bank/{bank}', [Bank_Controller::class, 'update'])->name('bank.update');
        Route::delete('/bank/{bank}', [Bank_Controller::class, 'destroy'])->name('bank.destroy');

        Route::get('/kelamin', [Kelamin_Controller::class, 'index'])->name('kelamin.index');
        Route::post('/kelamin', [Kelamin_Controller::class, 'store'])->name('kelamin.store');
        Route::put('/kelamin/{kelamin}', [Kelamin_Controller::class, 'update'])->name('kelamin.update');
        Route::delete('/kelamin/{kelamin}', [Kelamin_Controller::class, 'destroy'])->name('kelamin.destroy');

        Route::get('/loket', [Loket_Controller::class, 'index'])->name('loket.index');
        Route::post('/loket', [Loket_Controller::class, 'store'])->name('loket.store');
        Route::put('/loket/{loket}', [Loket_Controller::class, 'update'])->name('loket.update');
        Route::delete('/loket/{loket}', [Loket_Controller::class, 'destroy'])->name('loket.destroy');

        Route::get('/pekerjaan', [Pekerjaan_Controller::class, 'index'])->name('pekerjaan.index');
        Route::post('/pekerjaan', [Pekerjaan_Controller::class, 'store'])->name('pekerjaan.store');
        Route::put('/pekerjaan/{pekerjaan}', [Pekerjaan_Controller::class, 'update'])->name('pekerjaan.update');
        Route::delete('/pekerjaan/{pekerjaan}', [Pekerjaan_Controller::class, 'destroy'])->name('pekerjaan.destroy');

        Route::get('/pendidikan', [Pendidikan_Controller::class, 'index'])->name('pendidikan.index');
        Route::post('/pendidikan', [Pendidikan_Controller::class, 'store'])->name('pendidikan.store');
        Route::put('/pendidikan/{pendidikan}', [Pendidikan_Controller::class, 'update'])->name('pendidikan.update');
        Route::delete('/pendidikan/{pendidikan}', [Pendidikan_Controller::class, 'destroy'])->name('pendidikan.destroy');

        Route::get('/penjamin', [Penjamin_Controller::class, 'index'])->name('penjamin.index');
        Route::post('/penjamin', [Penjamin_Controller::class, 'store'])->name('penjamin.store');
        Route::put('/penjamin/{penjamin}', [Penjamin_Controller::class, 'update'])->name('penjamin.update');
        Route::delete('/penjamin/{penjamin}', [Penjamin_Controller::class, 'destroy'])->name('penjamin.destroy');

        Route::get('/pernikahan', [Pernikahan_Controller::class, 'index'])->name('pernikahan.index');
        Route::post('/pernikahan', [Pernikahan_Controller::class, 'store'])->name('pernikahan.store');
        Route::put('/pernikahan/{pernikahan}', [Pernikahan_Controller::class, 'update'])->name('pernikahan.update');
        Route::delete('/pernikahan/{pernikahan}', [Pernikahan_Controller::class, 'destroy'])->name('pernikahan.destroy');

        Route::get('/suku', [Suku_Controller::class, 'index'])->name('suku.index');
        Route::post('/suku', [Suku_Controller::class, 'store'])->name('suku.store');
        Route::put('/suku/{suku}', [Suku_Controller::class, 'update'])->name('suku.update');
        Route::delete('/suku/{suku}', [Suku_Controller::class, 'destroy'])->name('suku.destroy');
    });

    // Grup untuk data manajemen
    Route::prefix('manajemen')->as('manajemen.')->group(function () {
        Route::get('/posker', [Posker_Controller::class, 'index'])->name('posker.index');
        Route::post('/posker', [Posker_Controller::class, 'store'])->name('posker.store');
        Route::put('/posker/{posker}', [Posker_Controller::class, 'update'])->name('posker.update');
        Route::delete('/posker/{posker}', [Posker_Controller::class, 'destroy'])->name('posker.destroy');
    });

    // Grup untuk data medis
    Route::prefix('medis')->as('medis.')->group(function () {
        Route::get('/alergi', [Alergi_Controller::class, 'index'])->name('alergi.index');
        Route::post('/alergi', [Alergi_Controller::class, 'store'])->name('alergi.store');
        Route::put('/alergi/{alergi}', [Alergi_Controller::class, 'update'])->name('alergi.update');
        Route::delete('/alergi/{alergi}', [Alergi_Controller::class, 'destroy'])->name('alergi.destroy');
        Route::post('/alergi/{alergi}', [Alergi_Controller::class, 'sync'])->name('alergi.sync');

        Route::get('/htt-pemeriksaan', [Htt_Pemeriksaan_Controller::class, 'index'])->name('htt-pemeriksaan.index');
        Route::post('/htt-pemeriksaan', [Htt_Pemeriksaan_Controller::class, 'store'])->name('htt-pemeriksaan.store');
        Route::put('/htt-pemeriksaan/{httPemeriksaan}', [Htt_Pemeriksaan_Controller::class, 'update'])->name('htt-pemeriksaan.update');
        Route::delete('/htt-pemeriksaan/{httPemeriksaan}', [Htt_Pemeriksaan_Controller::class, 'destroy'])->name('htt-pemeriksaan.destroy');

        Route::get('/htt-subpemeriksaan', [Htt_Subpemeriksaan_Controller::class, 'index'])->name('htt-subpemeriksaan.index');
        Route::post('/htt-subpemeriksaan', [Htt_Subpemeriksaan_Controller::class, 'store'])->name('htt-subpemeriksaan.store');
        Route::put('/htt-subpemeriksaan/{httSubpemeriksaan}', [Htt_Subpemeriksaan_Controller::class, 'update'])->name('htt-subpemeriksaan.update');
        Route::delete('/htt-subpemeriksaan/{httSubpemeriksaan}', [Htt_Subpemeriksaan_Controller::class, 'destroy'])->name('htt-subpemeriksaan.destroy');

        Route::get('/laboratorium-bidang', [Laboratorium_Bidang_Controller::class, 'index'])->name('laboratorium-bidang.index');
        Route::post('/laboratorium-bidang', [Laboratorium_Bidang_Controller::class, 'store'])->name('laboratorium-bidang.store');
        Route::put('/laboratorium-bidang/{laboratoriumBidang}', [Laboratorium_Bidang_Controller::class, 'update'])->name('laboratorium-bidang.update');
        Route::delete('/laboratorium-bidang/{laboratoriumBidang}', [Laboratorium_Bidang_Controller::class, 'destroy'])->name('laboratorium-bidang.destroy');

        // TODO: Halaman Inertia module/master/medis/laboratorium-sub-bidang belum dibuat.
        // Sub-bidang diakses lewat modal dari halaman laboratorium-bidang (router.post/put/delete).
        // Route::get('/laboratorium-sub-bidang', [Laboratorium_Sub_Bidang_Controller::class, 'index'])->name('laboratorium-sub-bidang.index');
        Route::post('/laboratorium-sub-bidang', [Laboratorium_Sub_Bidang_Controller::class, 'store'])->name('laboratorium-sub-bidang.store');
        Route::put('/laboratorium-sub-bidang/{laboratoriumSubBidang}', [Laboratorium_Sub_Bidang_Controller::class, 'update'])->name('laboratorium-sub-bidang.update');
        Route::delete('/laboratorium-sub-bidang/{laboratoriumSubBidang}', [Laboratorium_Sub_Bidang_Controller::class, 'destroy'])->name('laboratorium-sub-bidang.destroy');

        Route::get('/icd9', [Icd9_Controller::class, 'index'])->name('icd9.index');
        Route::post('/icd9', [Icd9_Controller::class, 'store'])->name('icd9.store');
        Route::put('/icd9/{icd9}', [Icd9_Controller::class, 'update'])->name('icd9.update');
        Route::delete('/icd9/{icd9}', [Icd9_Controller::class, 'destroy'])->name('icd9.destroy');
        Route::post('/icd9/sync', [Icd9_Controller::class, 'sync'])->name('icd9.sync');

        Route::get('/icd10', [Icd10_Controller::class, 'index'])->name('icd10.index');
        Route::post('/icd10', [Icd10_Controller::class, 'store'])->name('icd10.store');
        Route::put('/icd10/{icd10}', [Icd10_Controller::class, 'update'])->name('icd10.update');
        Route::delete('/icd10/{icd10}', [Icd10_Controller::class, 'destroy'])->name('icd10.destroy');
        Route::post('/icd10/sync/{kode}', [Icd10_Controller::class, 'sync'])->name('icd10.sync');

        Route::get('/jenis-diet', [Jenis_Diet_Controller::class, 'index'])->name('jenis-diet.index');
        Route::post('/jenis-diet', [Jenis_Diet_Controller::class, 'store'])->name('jenis-diet.store');
        Route::put('/jenis-diet/{jenisDiet}', [Jenis_Diet_Controller::class, 'update'])->name('jenis-diet.update');
        Route::delete('/jenis-diet/{jenisDiet}', [Jenis_Diet_Controller::class, 'destroy'])->name('jenis-diet.destroy');

        Route::get('/makanan', [Makanan_Controller::class, 'index'])->name('makanan.index');
        Route::post('/makanan', [Makanan_Controller::class, 'store'])->name('makanan.store');
        Route::put('/makanan/{makanan}', [Makanan_Controller::class, 'update'])->name('makanan.update');
        Route::delete('/makanan/{makanan}', [Makanan_Controller::class, 'destroy'])->name('makanan.destroy');

        Route::post('/radiologi-jenis', [Radiologi_Controller::class, 'storeJenis'])->name('radiologi-jenis.store');
        Route::put('/radiologi-jenis/{radiologiJenis}', [Radiologi_Controller::class, 'updateJenis'])->name('radiologi-jenis.update');
        Route::delete('/radiologi-jenis/{radiologiJenis}', [Radiologi_Controller::class, 'destroyJenis'])->name('radiologi-jenis.destroy');

        Route::post('/radiologi-pemeriksaan', [Radiologi_Controller::class, 'storePemeriksaan'])->name('radiologi-pemeriksaan.store');
        Route::put('/radiologi-pemeriksaan/{radiologiPemeriksaan}', [Radiologi_Controller::class, 'updatePemeriksaan'])->name('radiologi-pemeriksaan.update');
        Route::delete('/radiologi-pemeriksaan/{radiologiPemeriksaan}', [Radiologi_Controller::class, 'destroyPemeriksaan'])->name('radiologi-pemeriksaan.destroy');

        Route::get('/sarana', [Sarana_Controller::class, 'index'])->name('sarana.index');
        Route::post('/sarana', [Sarana_Controller::class, 'store'])->name('sarana.store');
        Route::put('/sarana/{sarana}', [Sarana_Controller::class, 'update'])->name('sarana.update');
        Route::delete('/sarana/{sarana}', [Sarana_Controller::class, 'destroy'])->name('sarana.destroy');
        Route::post('/sarana/sync', [Sarana_Controller::class, 'sync'])->name('sarana.sync');

        Route::get('/spesialis', [Spesialis_Controller::class, 'index'])->name('spesialis.index');
        Route::post('/spesialis', [Spesialis_Controller::class, 'store'])->name('spesialis.store');
        Route::put('/spesialis/{spesialis}', [Spesialis_Controller::class, 'update'])->name('spesialis.update');
        Route::delete('/spesialis/{spesialis}', [Spesialis_Controller::class, 'destroy'])->name('spesialis.destroy');
        Route::post('/spesialis/sync', [Spesialis_Controller::class, 'sync'])->name('spesialis.sync');

        // TODO: Halaman Inertia module/master/medis/subspesialis belum dibuat.
        // Subspesialis diakses lewat modal dari halaman spesialis (router.post/put/delete).
        // Route::get('/subspesialis', [Subspesialis_Controller::class, 'index'])->name('subspesialis.index');
        Route::post('/subspesialis', [Subspesialis_Controller::class, 'store'])->name('subspesialis.store');
        Route::put('/subspesialis/{subspesialis}', [Subspesialis_Controller::class, 'update'])->name('subspesialis.update');
        Route::delete('/subspesialis/{subspesialis}', [Subspesialis_Controller::class, 'destroy'])->name('subspesialis.destroy');
        Route::post('/subspesialis/sync/{kode}', [Subspesialis_Controller::class, 'sync'])->name('subspesialis.sync');

        // ---- Pemetaan dokter ke subspesialis ----
        Route::get('/subspesialis-mapping', [SubspesialisMapping_Controller::class, 'index'])->name('subspesialis-mapping.index');
        Route::post('/subspesialis-mapping/pasang', [SubspesialisMapping_Controller::class, 'pasang'])->name('subspesialis-mapping.pasang');
        Route::delete('/subspesialis-mapping/lepas', [SubspesialisMapping_Controller::class, 'lepas'])->name('subspesialis-mapping.lepas');

        Route::get('/tindakan', [Tindakan_Controller::class, 'index'])->name('tindakan.index');
        Route::post('/tindakan', [Tindakan_Controller::class, 'store'])->name('tindakan.store');
        Route::put('/tindakan/{tindakan}', [Tindakan_Controller::class, 'update'])->name('tindakan.update');
        Route::delete('/tindakan/{tindakan}', [Tindakan_Controller::class, 'destroy'])->name('tindakan.destroy');
        // TODO: Tindakan_Controller tidak punya method sync(). Tidak ada pemanggil dari frontend.
        // Route::post('/tindakan/sync', [Tindakan_Controller::class, 'sync'])->name('tindakan.sync');

        Route::get('/radiologi', [OrderRadiologi_Controller::class, 'index'])->name('radiologi.index');
        // TODO: method store/update/destroy/sync tidak ada di Radiologi_Controller.
        // Digestor jenis & pemeriksaan dipindah ke radiologi-jenis/* dan radiologi-pemeriksaan/*
        // (method storeJenis/storePemiksaans et cetera). Route lama ini sisa refactor.
        // Route::post('/radiologi', [OrderRadiologi_Controller::class, 'store'])->name('radiologi.store');
        // Route::put('/radiologi/{radiologi}', [Radiologi_Controller::class, 'update'])->name('radiologi.update');
        // Route::delete('/radiologi/{radiologi}', [Radiologi_Controller::class, 'destroy'])->name('radiologi.destroy');
        // Route::post('/radiologi/sync', [Radiologi_Controller::class, 'sync'])->name('radiologi.sync');

        Route::get('/instruksi-obat', [Instruksi_Obat_Controller::class, 'index'])->name('instruksi-obat.index');
        Route::post('/instruksi-obat', [Instruksi_Obat_Controller::class, 'store'])->name('instruksi-obat.store');
        Route::put('/instruksi-obat/{instruksiObat}', [Instruksi_Obat_Controller::class, 'update'])->name('instruksi-obat.update');
        Route::delete('/instruksi-obat/{instruksiObat}', [Instruksi_Obat_Controller::class, 'destroy'])->name('instruksi-obat.destroy');

        Route::get('/penggunaan-obat', [Penggunaan_Obat_Controller::class, 'index'])->name('penggunaan-obat.index');
        Route::post('/penggunaan-obat', [Penggunaan_Obat_Controller::class, 'store'])->name('penggunaan-obat.store');
        Route::put('/penggunaan-obat/{id}', [Penggunaan_Obat_Controller::class, 'update'])->name('penggunaan-obat.update');
        Route::delete('/penggunaan-obat/{id}', [Penggunaan_Obat_Controller::class, 'destroy'])->name('penggunaan-obat.destroy');

        Route::get('/poli', [Poli_Controller::class, 'index'])->name('poli.index');
        Route::post('/poli', [Poli_Controller::class, 'store'])->name('poli.store');
        Route::put('/poli/{id}', [Poli_Controller::class, 'update'])->name('poli.update');
        Route::delete('/poli/{id}', [Poli_Controller::class, 'destroy'])->name('poli.destroy');
        Route::post('/poli/sync', [Poli_Controller::class, 'sync'])->name('poli.sync');

        Route::get('/kategori-tindakan', [Kategori_Tindakan_Controller::class, 'index'])->name('kategori-tindakan.index');
        Route::post('/kategori-tindakan', [Kategori_Tindakan_Controller::class, 'store'])->name('kategori-tindakan.store');
        Route::put('/kategori-tindakan/{id}', [Kategori_Tindakan_Controller::class, 'update'])->name('kategori-tindakan.update');
        Route::delete('/kategori-tindakan/{id}', [Kategori_Tindakan_Controller::class, 'destroy'])->name('kategori-tindakan.destroy');

        // ---- Matriks tarif reguler (nomor SK terkunci, temuan #16) ----
        Route::get('/tarif/tindakan', [Tarif_Controller::class, 'tindakanIndex'])->name('tarif.tindakan.index');
        Route::post('/tarif/tindakan', [Tarif_Controller::class, 'tindakanStore'])->name('tarif.tindakan.store');
        Route::delete('/tarif/tindakan/{tarif}', [Tarif_Controller::class, 'tindakanDestroy'])->name('tarif.tindakan.destroy');
        Route::get('/tarif/administrasi', [Tarif_Controller::class, 'administrasiIndex'])->name('tarif.administrasi.index');
        Route::post('/tarif/administrasi', [Tarif_Controller::class, 'administrasiStore'])->name('tarif.administrasi.store');
        Route::delete('/tarif/administrasi/{tarif}', [Tarif_Controller::class, 'administrasiDestroy'])->name('tarif.administrasi.destroy');
        Route::get('/tarif/ruang', [Tarif_Controller::class, 'ruangIndex'])->name('tarif.ruang.index');
        Route::post('/tarif/ruang', [Tarif_Controller::class, 'ruangStore'])->name('tarif.ruang.store');
        Route::delete('/tarif/ruang/{tarif}', [Tarif_Controller::class, 'ruangDestroy'])->name('tarif.ruang.destroy');
        Route::get('/tarif/o2', [Tarif_Controller::class, 'o2Index'])->name('tarif.o2.index');
        Route::post('/tarif/o2', [Tarif_Controller::class, 'o2Store'])->name('tarif.o2.store');
        Route::delete('/tarif/o2/{tarif}', [Tarif_Controller::class, 'o2Destroy'])->name('tarif.o2.destroy');
        Route::get('/tarif/farmasi', [Tarif_Controller::class, 'farmasiIndex'])->name('tarif.farmasi.index');
        Route::post('/tarif/farmasi', [Tarif_Controller::class, 'farmasiStore'])->name('tarif.farmasi.store');
        Route::delete('/tarif/farmasi/{tarif}', [Tarif_Controller::class, 'farmasiDestroy'])->name('tarif.farmasi.destroy');

        // ---- Paket layanan + distribusi tarif ----
        Route::get('/paket', [Paket_Controller::class, 'index'])->name('paket.index');
        Route::post('/paket', [Paket_Controller::class, 'store'])->name('paket.store');
        Route::post('/paket/{paket}/detil', [Paket_Controller::class, 'tambahDetil'])->name('paket.detil.store');
        Route::post('/paket/{paket}/distribusi', [Paket_Controller::class, 'distribusiStore'])->name('paket.distribusi.store');
        Route::post('/paket/{paket}/nonaktifkan', [Paket_Controller::class, 'nonaktifkan'])->name('paket.nonaktifkan');

        // ---- Frekuensi aturan resep ----
        Route::get('/frekuensi', [Frekuensi_Controller::class, 'frekuensiIndex'])->name('frekuensi.index');
        Route::post('/frekuensi', [Frekuensi_Controller::class, 'frekuensiStore'])->name('frekuensi.store');
        Route::delete('/frekuensi/{frekuensi}', [Frekuensi_Controller::class, 'frekuensiDestroy'])->name('frekuensi.destroy');
        Route::get('/frekuensi-kategori', [Frekuensi_Controller::class, 'kategoriIndex'])->name('frekuensi-kategori.index');
        Route::post('/frekuensi-kategori', [Frekuensi_Controller::class, 'kategoriStore'])->name('frekuensi-kategori.store');
        Route::delete('/frekuensi-kategori/{kategori}', [Frekuensi_Controller::class, 'kategoriDestroy'])->name('frekuensi-kategori.destroy');

        // ---- Master penjamin (margin, ruangan, jenis peserta) ----
        Route::get('/margin-farmasi', [Penjamin_Master_Controller::class, 'marginFarmasiIndex'])->name('margin-farmasi.index');
        Route::post('/margin-farmasi', [Penjamin_Master_Controller::class, 'marginFarmasiStore'])->name('margin-farmasi.store');
        Route::delete('/margin-farmasi/{margin}', [Penjamin_Master_Controller::class, 'marginFarmasiDestroy'])->name('margin-farmasi.destroy');
        Route::get('/penjamin-ruangan', [Penjamin_Master_Controller::class, 'penjaminRuanganIndex'])->name('penjamin-ruangan.index');
        Route::post('/penjamin-ruangan', [Penjamin_Master_Controller::class, 'penjaminRuanganStore'])->name('penjamin-ruangan.store');
        Route::delete('/penjamin-ruangan/{ruangan}', [Penjamin_Master_Controller::class, 'penjaminRuanganDestroy'])->name('penjamin-ruangan.destroy');
        Route::get('/jenis-peserta-penjamin', [Penjamin_Master_Controller::class, 'jenisPesertaIndex'])->name('jenis-peserta.index');
        Route::post('/jenis-peserta-penjamin', [Penjamin_Master_Controller::class, 'jenisPesertaStore'])->name('jenis-peserta.store');
        Route::delete('/jenis-peserta-penjamin/{jenisPeserta}', [Penjamin_Master_Controller::class, 'jenisPesertaDestroy'])->name('jenis-peserta.destroy');

        // ---- Group laboratorium ----
        Route::get('/group-lab', [GroupLab_Controller::class, 'index'])->name('group-lab.index');
        Route::post('/group-lab', [GroupLab_Controller::class, 'store'])->name('group-lab.store');
        Route::post('/group-lab/{group}/item', [GroupLab_Controller::class, 'tambahItem'])->name('group-lab.item.store');
        Route::delete('/group-lab/{group}/item/{item}', [GroupLab_Controller::class, 'destroyItem'])->name('group-lab.item.destroy');

        // ---- Metadata master umum (snomed, ICD-O, negara, dst.) ----
        Route::get('/metadata/{kategori}', [Metadata_Controller::class, 'index'])->name('metadata.index');
        Route::post('/metadata/{kategori}', [Metadata_Controller::class, 'store'])->name('metadata.store');
        Route::delete('/metadata/{kategori}/{id}', [Metadata_Controller::class, 'destroy'])->name('metadata.destroy');
    });

    // Grup untuk Gudang
    Route::prefix('gudang')->as('gudang.')->group(function () {
        Route::get('/satuan-barang', [Satuan_Barang_Controller::class, 'index'])->name('satuan-barang.index');
        Route::post('/satuan-barang', [Satuan_Barang_Controller::class, 'store'])->name('satuan-barang.store');
        Route::put('/satuan-barang/{satuanbarang}', [Satuan_Barang_Controller::class, 'update'])->name('satuan-barang.update');
        Route::delete('/satuan-barang/{satuanbarang}', [Satuan_Barang_Controller::class, 'destroy'])->name('satuan-barang.destroy');

        Route::get('/kategori-barang', [Kategori_Barang_Controller::class, 'index'])->name('kategori-barang.index');
        Route::post('/kategori-barang', [Kategori_Barang_Controller::class, 'store'])->name('kategori-barang.store');
        Route::put('/kategori-barang/{kategoribarang}', [Kategori_Barang_Controller::class, 'update'])->name('kategori-barang.update');
        Route::delete('/kategori-barang/{kategoribarang}', [Kategori_Barang_Controller::class, 'destroy'])->name('kategori-barang.destroy');

        Route::get('/supplier', [Supplier_Controller::class, 'index'])->name('supplier.index');
        Route::post('/supplier', [Supplier_Controller::class, 'store'])->name('supplier.store');
        Route::put('/supplier/{supplier}', [Supplier_Controller::class, 'update'])->name('supplier.update');
        Route::delete('/supplier/{supplier}', [Supplier_Controller::class, 'destroy'])->name('supplier.destroy');

        Route::get('/daftar-harga-jual', [Daftar_Harga_Jual_Controller::class, 'index'])->name('daftar-harga-jual.index');
        Route::post('/daftar-harga-jual', [Daftar_Harga_Jual_Controller::class, 'store'])->name('daftar-harga-jual.store');
        Route::put('/daftar-harga-jual/{daftarHargaJual}', [Daftar_Harga_Jual_Controller::class, 'update'])->name('daftar-harga-jual.update');
        Route::delete('/daftar-harga-jual/{daftarHargaJual}', [Daftar_Harga_Jual_Controller::class, 'destroy'])->name('daftar-harga-jual.destroy');

        // Daftar Harga Jual Klinik
        Route::get('/daftar-harga-jual-klinik', [Daftar_Harga_Jual_Klinik_Controller::class, 'index'])->name('daftar-harga-jual-klinik.index');
        Route::post('/daftar-harga-jual-klinik', [Daftar_Harga_Jual_Klinik_Controller::class, 'store'])->name('daftar-harga-jual-klinik.store');
        Route::put('/daftar-harga-jual-klinik/{daftarHargaJualKlinik}', [Daftar_Harga_Jual_Klinik_Controller::class, 'update'])->name('daftar-harga-jual-klinik.update');
        Route::delete('/daftar-harga-jual-klinik/{daftarHargaJualKlinik}', [Daftar_Harga_Jual_Klinik_Controller::class, 'destroy'])->name('daftar-harga-jual-klinik.destroy');

        // API routes untuk dialog setting harga jual
        Route::get('/setting-harga-jual/get-settings', [Setting_Harga_Jual_Controller::class, 'getSettings'])
            ->name('setting-harga-jual.get-settings');
        Route::post('/setting-harga-jual', [Setting_Harga_Jual_Controller::class, 'store'])
            ->name('setting-harga-jual.store');
        Route::post('/setting-harga-jual-utama', [Setting_Harga_Jual_Controller::class, 'storeUtama'])
            ->name('setting-harga-jual-utama.store');

        // Routes untuk setting harga jual utama (jika masih diperlukan sebagai page terpisah)
        // TODO: Halaman Inertia module/master/gudang/setting-harga-jual-utama belum dibuat.
        // Pengaturan ini diakses lewat modal, bukan halaman penuh.
        // Route::get('/setting-harga-jual-utama', [Setting_Harga_Jual_Utama_Controller::class, 'index'])->name('setting-harga-jual-utama.index');
        Route::put('/setting-harga-jual-utama/{settingHargaJualUtama}', [Setting_Harga_Jual_Utama_Controller::class, 'update'])->name('setting-harga-jual-utama.update');
        Route::delete('/setting-harga-jual-utama/{settingHargaJualUtama}', [Setting_Harga_Jual_Utama_Controller::class, 'destroy'])->name('setting-harga-jual-utama.destroy');

        Route::get('/daftar-barang', [Daftar_Barang_Controller::class, 'index'])->name('daftar-barang.index');
        Route::post('/daftar-barang', [Daftar_Barang_Controller::class, 'store'])->name('daftar-barang.store');
        Route::put('/daftar-barang/{daftarBarang}', [Daftar_Barang_Controller::class, 'update'])->name('daftar-barang.update');
        Route::delete('/daftar-barang/{daftarBarang}', [Daftar_Barang_Controller::class, 'destroy'])->name('daftar-barang.destroy');
    });
});

Route::get('/', function () {
    return redirect()->route('login'); // Redirect ke route login
})->name('home');

// Pemicu reset demo dari luar (cron InfinityFree yang GET, pipeline GitLab terjadwal, dsb.).
// Tanpa middleware auth — dipengaman lewat token di controller (header atau kueri).
Route::match(['get', 'post'], '/demo/reset-webhook', [Webhook_Reset_Controller::class, 'reset']);

Route::middleware(['auth', 'verified'])->prefix('integrasi')->as('integrasi.')->group(function () {
    // Jejak bridging (audit N-58): semua panggilan keluar yang tercatat.
    Route::get('/jejak-bridging', [Jejak_Bridging_Controller::class, 'index'])->name('jejak.index');
});

Route::middleware(['auth', 'verified'])->prefix('pasien')->as('pasien.')->group(
    function () {
        Route::post('/store', [PasienController::class, 'store'])->name('store');
        Route::get('/', [PasienController::class, 'index'])->name('index');
        Route::post('/verifikasi', [PasienController::class, 'verifikasi'])->name('verifikasi');
        Route::post('/update', [PasienController::class, 'update'])->name('update');
        Route::post('/sinkron-bpjs', [PasienController::class, 'sinkronBPJS'])->name('sinkron-bpjs');
        Route::post('/panggil/{id}', [PasienController::class, 'panggil'])->name('panggil');
        Route::get('/singkron', [PasienController::class, 'singkron'])->name('singkron');
        Route::get('/riwayat/{no_rm}', [PasienController::class, 'riwayat'])->name('riwayat');
        Route::get('/kabupaten/{provinceId}', [PasienController::class, 'getKabupaten'])->name('kabupaten');
        Route::get('/kecamatan/{regencyId}', [PasienController::class, 'getKecamatan'])->name('kecamatan');
        Route::get('/desa/{districtId}', [PasienController::class, 'getDesa'])->name('desa');

        // Signature routes
        Route::get('/surat-persetujuan-umum/{id}', [PasienController::class, 'generateSuratPersetujuanPdf'])->name('surat-persetujuan-umum');
        // TODO: PasienController tidak punya method saveSignature(). Tidak ada pemanggil dari frontend.
        // Route::post('/save-signature', [PasienController::class, 'saveSignature'])->name('save-signature');
        // Route::post('/get-patient-data-pdf', [PasienController::class, 'getPatientDataForPdf'])->name('get-patient-data-pdf');
        // Route::post('/update-gen-const', [PasienController::class, 'updateGenConst'])->name('update-gen-const');
        // Route::post('/save-pdf-to-server', [PasienController::class, 'savePdfToServer'])->name('save-pdf-to-server');
    }
);

Route::get('/pendaftaran', [Pendaftaran_Controller::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('pendaftaran');

// API master data
// Master data-dropdown untuk form pendaftaran. Mengembalikan data pasien,
// penjamin, poli, dan dokter sehingga wajib dibatasi untuk staff.
Route::middleware('auth')->prefix('api/master')->group(function () {
    Route::get('/pasien', [Pendaftaran_Controller::class, 'getPasienList']);
    Route::get('/poli', [Pendaftaran_Controller::class, 'getPoliList']);
    Route::get('/penjamin', [Pendaftaran_Controller::class, 'getPenjaminList']);
    Route::post('/dokter/by-poli', [Pendaftaran_Controller::class, 'getDokterByPoli']);
    Route::get('/pasien/search', [Pendaftaran_Controller::class, 'searchPasien']);
    // HTT API
    Route::get('/htt/pemeriksaan', [Htt_Pemeriksaan_Controller::class, 'listAll']);
    Route::get('/htt/subpemeriksaan/{pemeriksaanId}', [Htt_Subpemeriksaan_Controller::class, 'getByPemeriksaan']);
    Route::get('/htt/subpemeriksaan', [Htt_Subpemeriksaan_Controller::class, 'listAll']);
    // Tindakan API - gunakan controller, bukan model langsung
    Route::get('/tindakan', [Tindakan_Controller::class, 'listAll']);
});
Route::get('/pendaftaran-online', [Pendaftaran_online_Controller::class, 'index'])->name('pendaftaran-online');
Route::post('/pendaftaran-online/ambil-antrian', [Pendaftaran_online_Controller::class, 'ambilAntrian'])->name('pendaftaran-online.ambil-antrian');
Route::get('/pendaftaran-online/cetak-antrian', [Pendaftaran_online_Controller::class, 'cetakAntrian'])->name('pendaftaran-online.cetak-antrian');
Route::post('/pendaftaran-online/add', [Pendaftaran_online_Controller::class, 'add'])->name('pendaftaran-online.add');

Route::middleware(['auth', 'verified', 'modul:gudang'])->prefix('pembelian')->as('pembelian.')->group(function () {
    Route::get('/', [Pembelian_Controller::class, 'index'])->name('index');
    Route::post('/add', [Pembelian_Controller::class, 'store'])->name('add');
    Route::get('/{nomor_faktur}/pdf', [Pembelian_Controller::class, 'generatePdf'])->name('pdf');
});

// Tempat tidur: papan kosong dan penugasan atomik.
Route::middleware(['auth', 'verified', 'modul:rawat_inap'])->prefix('rawat-inap')->as('rawat-inap.')->group(function () {
    Route::get('/tempat-tidur', [TempatTidur_Controller::class, 'index'])->name('tempat-tidur.index');
    Route::post('/tempat-tidur/kohirkan', [TempatTidur_Controller::class, 'kohirkan'])->name('tempat-tidur.kohirkan');
    Route::post('/tempat-tidur/lepas', [TempatTidur_Controller::class, 'lepas'])->name('tempat-tidur.lepas');

    // Rekonsiliasi obat tiga titik (N-30.10).
    Route::get('/rekonsiliasi', [Rekonsiliasi_Controller::class, 'index'])->name('rekonsiliasi.index');
    Route::post('/rekonsiliasi', [Rekonsiliasi_Controller::class, 'store'])->name('rekonsiliasi.store');

    // Mutasi antar ruang + tarif kamar per kelas (rumah sakit).
    Route::get('/mutasi', [Mutasi_Controller::class, 'index'])->name('mutasi.index');
    Route::post('/mutasi', [Mutasi_Controller::class, 'store'])->name('mutasi.store');
    Route::get('/tarif-kamar', [TarifKamar_Controller::class, 'index'])->name('tarif-kamar.index');
    Route::post('/tarif-kamar', [TarifKamar_Controller::class, 'store'])->name('tarif-kamar.store');
    Route::put('/tarif-kamar/{id}', [TarifKamar_Controller::class, 'update'])->name('tarif-kamar.update');
    Route::delete('/tarif-kamar/{id}', [TarifKamar_Controller::class, 'destroy'])->name('tarif-kamar.destroy');
});

// Rumah Sakit: billing ranap terintegrasi (akomodasi + visite + tindakan + obat).
Route::middleware(['auth', 'verified', 'modul:billing'])->prefix('billing')->as('billing.')->group(function () {
    Route::get('/', [Billing_Controller::class, 'index'])->name('index');
    Route::post('/', [Billing_Controller::class, 'store'])->name('store');
    Route::post('/{billing}/kunci', [Billing_Controller::class, 'kunci'])->name('kunci');
});

// Bedah: operasi dengan state machine dan durasi dihitung server.
Route::middleware(['auth', 'verified', 'modul:bedah'])->prefix('bedah')->as('bedah.')->group(function () {
    Route::get('/operasi', [Operasi_Controller::class, 'index'])->name('operasi.index');
    Route::get('/operasi/create', [Operasi_Controller::class, 'create'])->name('operasi.create');
    Route::post('/operasi', [Operasi_Controller::class, 'store'])->name('operasi.store');
    Route::get('/operasi/{operasi}', [Operasi_Controller::class, 'show'])->name('operasi.show');
    Route::post('/operasi/{operasi}/mulai', [Operasi_Controller::class, 'mulai'])->name('operasi.mulai');
    Route::post('/operasi/{operasi}/selesaikan', [Operasi_Controller::class, 'selesaikan'])->name('operasi.selesaikan');
    Route::post('/operasi/{operasi}/batalkan', [Operasi_Controller::class, 'batalkan'])->name('operasi.batalkan');
});

// Obstetri: catatan persalinan dan kelahiran.
Route::middleware(['auth', 'verified', 'modul:obstetri'])->prefix('obstetri')->as('obstetri.')->group(function () {
    Route::get('/persalinan', [Persalinan_Controller::class, 'index'])->name('persalinan.index');
    Route::post('/persalinan', [Persalinan_Controller::class, 'store'])->name('persalinan.store');
    Route::post('/persalinan/{persalinan}/kelahiran', [Persalinan_Controller::class, 'catatKelahiran'])->name('persalinan.kelahiran');
});

// Rumah Sakit: SEP BPJS (manajemen lokal + antrean bridging).
Route::middleware(['auth', 'verified', 'modul:sep'])->prefix('sep')->as('sep.')->group(function () {
    Route::get('/', [Sep_Controller::class, 'index'])->name('index');
    Route::post('/', [Sep_Controller::class, 'store'])->name('store');
    Route::put('/{sep}', [Sep_Controller::class, 'update'])->name('update');
    Route::delete('/{sep}', [Sep_Controller::class, 'destroy'])->name('destroy');
});

// Rumah Sakit: visite DPJP.
Route::middleware(['auth', 'verified', 'modul:visite'])->prefix('visite')->as('visite.')->group(function () {
    Route::get('/', [Visite_Controller::class, 'index'])->name('index');
    Route::post('/', [Visite_Controller::class, 'store'])->name('store');
    Route::post('/{visite}/selesai', [Visite_Controller::class, 'selesai'])->name('selesai');
    Route::post('/{visite}/batal', [Visite_Controller::class, 'batal'])->name('batal');
});

// Rumah Sakit: depo farmasi rawat inap.
Route::middleware(['auth', 'verified', 'modul:depo_farmasi'])->prefix('depo')->as('depo.')->group(function () {
    Route::get('/', [Depo_Controller::class, 'index'])->name('index');
    Route::post('/', [Depo_Controller::class, 'store'])->name('store');
    Route::post('/{depo}/stok', [Depo_Controller::class, 'tambahStok'])->name('stok');
    Route::post('/{depo}/distribusi', [Depo_Controller::class, 'distribusi'])->name('distribusi');
});

// Rumah Sakit: layanan penunjang (ICU/HD, CSSD, bank darah, jenazah, ambulance, laundry).
Route::middleware(['auth', 'verified', 'modul:layanan_khusus'])->prefix('layanan-khusus')->as('layanan-khusus.')->group(function () {
    Route::get('/', [LayananKhusus_Controller::class, 'index'])->name('index');
    Route::post('/', [LayananKhusus_Controller::class, 'store'])->name('store');
    Route::put('/{id}', [LayananKhusus_Controller::class, 'update'])->name('update');
    Route::delete('/{id}', [LayananKhusus_Controller::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'verified', 'modul:cssd'])->prefix('cssd')->as('cssd.')->group(function () {
    Route::get('/', [Cssd_Controller::class, 'index'])->name('index');
    Route::post('/', [Cssd_Controller::class, 'store'])->name('store');
    Route::put('/{id}', [Cssd_Controller::class, 'update'])->name('update');
    Route::delete('/{id}', [Cssd_Controller::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'verified', 'modul:bank_darah'])->prefix('bank-darah')->as('bank-darah.')->group(function () {
    Route::get('/', [BankDarah_Controller::class, 'index'])->name('index');
    Route::post('/', [BankDarah_Controller::class, 'store'])->name('store');
    Route::put('/{id}', [BankDarah_Controller::class, 'update'])->name('update');
    Route::delete('/{id}', [BankDarah_Controller::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'verified', 'modul:jenazah'])->prefix('jenazah')->as('jenazah.')->group(function () {
    Route::get('/', [Jenazah_Controller::class, 'index'])->name('index');
    Route::post('/', [Jenazah_Controller::class, 'store'])->name('store');
    Route::put('/{id}', [Jenazah_Controller::class, 'update'])->name('update');
    Route::delete('/{id}', [Jenazah_Controller::class, 'destroy'])->name('destroy');
    Route::post('/{id}/keluar', [Jenazah_Controller::class, 'keluarkan'])->name('keluar');
});

Route::middleware(['auth', 'verified', 'modul:ambulance'])->prefix('ambulance')->as('ambulance.')->group(function () {
    Route::get('/', [Ambulance_Controller::class, 'index'])->name('index');
    Route::post('/', [Ambulance_Controller::class, 'store'])->name('store');
    Route::put('/{id}', [Ambulance_Controller::class, 'update'])->name('update');
    Route::delete('/{id}', [Ambulance_Controller::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'verified', 'modul:laundry'])->prefix('laundry')->as('laundry.')->group(function () {
    Route::get('/', [Laundry_Controller::class, 'index'])->name('index');
    Route::post('/', [Laundry_Controller::class, 'store'])->name('store');
    Route::put('/{id}', [Laundry_Controller::class, 'update'])->name('update');
    Route::delete('/{id}', [Laundry_Controller::class, 'destroy'])->name('destroy');
});

// Rumah Sakit: pelaporan SIRS + dashboard BOR.
Route::middleware(['auth', 'verified', 'modul:sirs'])->prefix('sirs')->as('sirs.')->group(function () {
    Route::get('/', [Sirs_Controller::class, 'index'])->name('index');
    Route::post('/', [Sirs_Controller::class, 'susun'])->name('store');
    Route::post('/{laporan}/kirim', [Sirs_Controller::class, 'kirim'])->name('kirim');
});

// Program puskesmas: KIA + KB.
Route::middleware(['auth', 'verified', 'modul:kia'])->prefix('prog/kia')->as('prog.kia.')->group(function () {
    Route::get('/', [Kia_Controller::class, 'index'])->name('index');
    Route::post('/', [Kia_Controller::class, 'ibuStore'])->name('store');
    Route::post('/{kia}/kunjungan', [Kia_Controller::class, 'kunjunganStore'])->name('kunjungan');
});

Route::middleware(['auth', 'verified', 'modul:kb'])->prefix('prog/kb')->as('prog.kb.')->group(function () {
    Route::get('/', [Kb_Controller::class, 'index'])->name('index');
    Route::post('/', [Kb_Controller::class, 'store'])->name('store');
    Route::post('/{kb}/kontrol', [Kb_Controller::class, 'kontrol'])->name('kontrol');
});

// Program puskesmas: imunisasi IDAI.
Route::middleware(['auth', 'verified', 'modul:imunisasi'])->prefix('prog/imunisasi')->as('prog.imunisasi.')->group(function () {
    Route::get('/', [Imunisasi_Controller::class, 'index'])->name('index');
    Route::post('/', [Imunisasi_Controller::class, 'store'])->name('store');
    Route::post('/jadwal', [Imunisasi_Controller::class, 'jadwalStore'])->name('jadwal');
});

// Program puskesmas: gizi masyarakat + kesehatan lingkungan.
Route::middleware(['auth', 'verified', 'modul:gizi'])->prefix('prog/gizi')->as('prog.gizi.')->group(function () {
    Route::get('/', [Gizi_Controller::class, 'index'])->name('index');
    Route::post('/', [Gizi_Controller::class, 'store'])->name('store');
    Route::post('/acuan', [Gizi_Controller::class, 'acuanStore'])->name('acuan');
});

Route::middleware(['auth', 'verified', 'modul:kesling'])->prefix('prog/kesling')->as('prog.kesling.')->group(function () {
    Route::get('/', [Kesling_Controller::class, 'index'])->name('index');
    Route::post('/', [Kesling_Controller::class, 'store'])->name('store');
});

// Program puskesmas: surveilans + SPM + PIS-PK.
Route::middleware(['auth', 'verified', 'modul:surveilans'])->prefix('prog/surveilans')->as('prog.surveilans.')->group(function () {
    Route::get('/', [Surveilans_Controller::class, 'index'])->name('index');
    Route::post('/', [Surveilans_Controller::class, 'laporStore'])->name('store');
    Route::post('/penyakit', [Surveilans_Controller::class, 'penyakitStore'])->name('penyakit');
    Route::post('/lapor', [Surveilans_Controller::class, 'laporStore'])->name('lapor');
    Route::get('/alert', [Surveilans_Controller::class, 'alerts'])->name('alert');
});

Route::middleware(['auth', 'verified', 'modul:spm'])->prefix('prog/spm')->as('prog.spm.')->group(function () {
    Route::get('/', [Spm_Controller::class, 'index'])->name('index');
    Route::post('/', [Spm_Controller::class, 'susun'])->name('store');
});

Route::middleware(['auth', 'verified', 'modul:pis_pk'])->prefix('prog/pispk')->as('prog.pispk.')->group(function () {
    Route::get('/', [PisPk_Controller::class, 'index'])->name('index');
    Route::post('/', [PisPk_Controller::class, 'keluargaStore'])->name('store');
    Route::post('/keluarga', [PisPk_Controller::class, 'keluargaStore'])->name('keluarga');
    Route::post('/indikator', [PisPk_Controller::class, 'indikatorStore'])->name('indikator');
    Route::post('/hitung', [PisPk_Controller::class, 'hitung'])->name('hitung');
});

// Rumah Sakit: penilaian ICU + jadwal hemodialisa.
Route::middleware(['auth', 'verified', 'modul:layanan_khusus'])->prefix('icu')->as('icu.')->group(function () {
    Route::get('/', [Icu_Controller::class, 'index'])->name('index');
    Route::post('/', [Icu_Controller::class, 'store'])->name('store');
});

Route::middleware(['auth', 'verified', 'modul:layanan_khusus'])->prefix('hd')->as('hd.')->group(function () {
    Route::get('/', [Hd_Controller::class, 'index'])->name('index');
    Route::post('/', [Hd_Controller::class, 'store'])->name('store');
    Route::post('/{hd}/selesai', [Hd_Controller::class, 'selesai'])->name('selesai');
    Route::post('/{hd}/batal', [Hd_Controller::class, 'batal'])->name('batal');
});

// Rumah Sakit tipe B/A: radioterapi + forensik & visum.
Route::middleware(['auth', 'verified', 'modul:radioterapi'])->prefix('radioterapi')->as('radioterapi.')->group(function () {
    Route::get('/', [Radioterapi_Controller::class, 'index'])->name('index');
    Route::post('/', [Radioterapi_Controller::class, 'store'])->name('store');
    Route::post('/{id}/selesai', [Radioterapi_Controller::class, 'selesai'])->name('selesai');
    Route::post('/{id}/batal', [Radioterapi_Controller::class, 'batal'])->name('batal');
});

Route::middleware(['auth', 'verified', 'modul:forensik'])->prefix('forensik')->as('forensik.')->group(function () {
    Route::get('/', [Visum_Controller::class, 'index'])->name('index');
    Route::post('/', [Visum_Controller::class, 'store'])->name('store');
    Route::post('/{id}/final', [Visum_Controller::class, 'finalkan'])->name('final');
});

// Rumah Sakit tipe B/A: residensi + transplantasi + penelitian klinis.
Route::middleware(['auth', 'verified', 'modul:residensi'])->prefix('residensi')->as('residensi.')->group(function () {
    Route::get('/', [Residensi_Controller::class, 'index'])->name('index');
    Route::post('/', [Residensi_Controller::class, 'store'])->name('store');
    Route::post('/logbook/{id}/verifikasi', [Residensi_Controller::class, 'verifikasiLogbook'])->name('logbook');
});

Route::middleware(['auth', 'verified', 'modul:transplantasi'])->prefix('transplantasi')->as('transplantasi.')->group(function () {
    Route::get('/', [Transplantasi_Controller::class, 'index'])->name('index');
    Route::post('/', [Transplantasi_Controller::class, 'store'])->name('store');
    Route::post('/cocokkan', [Transplantasi_Controller::class, 'cocokkan'])->name('cocokkan');
});

Route::middleware(['auth', 'verified', 'modul:penelitian'])->prefix('penelitian')->as('penelitian.')->group(function () {
    Route::get('/', [Penelitian_Controller::class, 'index'])->name('index');
    Route::post('/', [Penelitian_Controller::class, 'store'])->name('store');
    Route::post('/{id}/status', [Penelitian_Controller::class, 'ubahStatus'])->name('status');
});

Route::middleware(['auth', 'verified', 'modul:gudang'])->prefix('gudang')->as('gudang.')->group(function () {
    Route::get('/stok-barang', [Stok_Barang_Controller::class, 'index'])->name('stok-barang.index');
    Route::post('/stok-barang/penyesuaian', [Stok_Barang_Controller::class, 'penyesuaian'])->name('stok-barang.penyesuaian');
    Route::get('/stok-inventaris', [Stok_Inventaris_Controller::class, 'index'])->name('stok-inventaris.index');
    Route::post('/stok-inventaris/penyesuaian', [Stok_Inventaris_Controller::class, 'penyesuaian'])->name('stok-inventaris.penyesuaian');
    Route::get('/stok-obat-klinik', [Stok_Obat_Klinik_Controller::class, 'index'])->name('stok-obat-klinik.index');
    Route::post('/stok-obat-klinik/penyesuaian', [Stok_Obat_Klinik_Controller::class, 'penyesuaian'])->name('stok-obat-klinik.penyesuaian');
    Route::get('/stok-inventaris-klinik', [Stok_Inventaris_Klinik_Controller::class, 'index'])->name('stok-inventaris-klinik.index');
    Route::post('/stok-inventaris-klinik/penyesuaian', [Stok_Inventaris_Klinik_Controller::class, 'penyesuaian'])->name('stok-inventaris-klinik.penyesuaian');

    // Permintaan Barang
    Route::get('/permintaan-barang', [Permintaan_Barang_Controller::class, 'index'])->name('permintaan-barang.index');
    Route::post('/permintaan-barang', [Permintaan_Barang_Controller::class, 'store'])->name('permintaan-barang.store');

    Route::get('/daftar-permintaan-barang', [Daftar_Permintaan_Barang_Controller::class, 'index'])->name('daftar-permintaan-barang.index');
    Route::post('/daftar-permintaan-barang/konfirmasi', [Daftar_Permintaan_Barang_Controller::class, 'konfirmasi'])->name('daftar-permintaan-barang.konfirmasi');
    Route::get('/daftar-permintaan-barang/generate-pdf/{kodeRequest}', [Daftar_Permintaan_Barang_Controller::class, 'generatePdf'])->name('daftar-permintaan-barang.generate-pdf');

    Route::get('/data-barang-keluar', [Data_Barang_Keluar_Controller::class, 'index'])->name('data-barang-keluar.index');

    Route::get('/pengeluaran-barang', [Pengeluaran_Barang_Controller::class, 'index'])->name('pengeluaran-barang.index');
    Route::post('/pengeluaran-barang', [Pengeluaran_Barang_Controller::class, 'store'])->name('pengeluaran-barang.store');
});

// Pelayanan routes
Route::middleware(['auth', 'verified'])->prefix('pelayanan')->as('pelayanan.')->group(function () {
    Route::get('/', [PelayananController::class, 'index'])->name('index');
    Route::get('/so-perawat', [Pelayanan_So_Perawat_Controller::class, 'index'])->name('so-perawat.index');
    Route::get('/so-perawat/{norawat}', [Pelayanan_So_Perawat_Controller::class, 'show'])->name('so-perawat.show');
    Route::get('/so-perawat/edit/{norawat}', [Pelayanan_So_Perawat_Controller::class, 'edit'])->name('so-perawat.edit');
    Route::post('/so-perawat', [Pelayanan_So_Perawat_Controller::class, 'store'])->name('so-perawat.store');
    Route::put('/so-perawat/{norawat}', [Pelayanan_So_Perawat_Controller::class, 'update'])->name('so-perawat.update');

    Route::get('/soap-dokter', [Pelayanan_Soap_Dokter_Controller::class, 'index'])->name('soap-dokter.index');
    Route::get('/soap-dokter/{norawat}', [Pelayanan_Soap_Dokter_Controller::class, 'show'])->name('soap-dokter.show');
    Route::get('/soap-dokter/edit/{norawat}', [Pelayanan_Soap_Dokter_Controller::class, 'edit'])->name('soap-dokter.edit');
    Route::get('/soap-dokter/konfirmasi/{norawat}', [Pelayanan_Soap_Dokter_Controller::class, 'konfirmasi'])->name('soap-dokter.konfirmasi');
    Route::post('/soap-dokter/konfirmasi/{norawat}', [Pelayanan_Soap_Dokter_Controller::class, 'storeKonfirmasi'])->name('soap-dokter.konfirmasi.store');
    Route::get('/soap-dokter/files/{norawat}', [Pelayanan_Soap_Dokter_Controller::class, 'getFiles'])->name('soap-dokter.files');
    Route::post('/soap-dokter', [Pelayanan_Soap_Dokter_Controller::class, 'store'])->name('soap-dokter.store');
    Route::put('/soap-dokter/{norawat}', [Pelayanan_Soap_Dokter_Controller::class, 'update'])->name('soap-dokter.update');

    // Soap Bidan (duplikat dari dokter namun render ke view bidan)
    Route::get('/soap-bidan', [Pelayanan_Soap_Bidan_Controller::class, 'index'])->name('soap-bidan.index');
    Route::get('/soap-bidan/{norawat}', [Pelayanan_Soap_Bidan_Controller::class, 'show'])->name('soap-bidan.show');
    Route::get('/soap-bidan/edit/{norawat}', [Pelayanan_Soap_Bidan_Controller::class, 'edit'])->name('soap-bidan.edit');
    Route::get('/soap-bidan/konfirmasi/{norawat}', [Pelayanan_Soap_Bidan_Controller::class, 'konfirmasi'])->name('soap-bidan.konfirmasi');
    Route::post('/soap-bidan/konfirmasi/{norawat}', [Pelayanan_Soap_Bidan_Controller::class, 'storeKonfirmasi'])->name('soap-bidan.konfirmasi.store');
    Route::get('/soap-bidan/files/{norawat}', [Pelayanan_Soap_Bidan_Controller::class, 'getFiles'])->name('soap-bidan.files');
    Route::post('/soap-bidan', [Pelayanan_Soap_Bidan_Controller::class, 'store'])->name('soap-bidan.store');
    Route::put('/soap-bidan/{norawat}', [Pelayanan_Soap_Bidan_Controller::class, 'update'])->name('soap-bidan.update');

    // Permintaan untuk Dokter
    Route::get('/soap-dokter/permintaan/{norawat}', [Pelayanan_Permintaan_Controller::class, 'show'])->name('soap-dokter.permintaan.show');
    Route::post('/soap-dokter/permintaan', [Pelayanan_Permintaan_Controller::class, 'store'])->name('soap-dokter.permintaan.store');
    Route::put('/soap-dokter/permintaan/{norawat}', [Pelayanan_Permintaan_Controller::class, 'update'])->name('soap-dokter.permintaan.update');

    // Permintaan untuk Bidan (menggunakan controller yang sama, view yang sama)
    Route::get('/soap-bidan/permintaan/{norawat}', [Pelayanan_Permintaan_Controller::class, 'show'])->name('soap-bidan.permintaan.show');
    Route::post('/soap-bidan/permintaan', [Pelayanan_Permintaan_Controller::class, 'store'])->name('soap-bidan.permintaan.store');
    Route::put('/soap-bidan/permintaan/{norawat}', [Pelayanan_Permintaan_Controller::class, 'update'])->name('soap-bidan.permintaan.update');

    Route::get('/soap-bidan/rujukan/{norawat}', [Pelayanan_Rujukan_Bidan_Controller::class, 'show'])->name('rujukan-bidan.show');
    Route::post('/soap-bidan/rujukan', [Pelayanan_Rujukan_Bidan_Controller::class, 'store'])->name('rujukan-bidan.store');
    Route::put('/soap-bidan/rujukan/{norawat}', [Pelayanan_Rujukan_Bidan_Controller::class, 'update'])->name('rujukan-bidan.update');
    Route::get('/soap-bidan/rujukan/cetak/{norawat}', [Pelayanan_Rujukan_Bidan_Controller::class, 'cetakSuratRujukan'])->name('rujukan-bidan.cetak');
    Route::get('/soap-bidan/rujukan/cetak-balik/{norawat}', [Pelayanan_Rujukan_Bidan_Controller::class, 'cetakSuratRujukanBalik'])->name('rujukan-bidan.cetak-balik');

    Route::get('/soap-dokter/rujukan/{norawat}', [Pelayanan_Rujukan_Controller::class, 'show'])->name('rujukan.show');
    Route::post('/soap-dokter/rujukan', [Pelayanan_Rujukan_Controller::class, 'store'])->name('rujukan.store');
    Route::put('/soap-dokter/rujukan/{norawat}', [Pelayanan_Rujukan_Controller::class, 'update'])->name('rujukan.update');
    Route::get('/soap-dokter/rujukan/cetak/{norawat}', [Pelayanan_Rujukan_Controller::class, 'cetakSuratRujukan'])->name('rujukan.cetak');
    Route::get('/soap-dokter/rujukan/cetak-balik/{norawat}', [Pelayanan_Rujukan_Controller::class, 'cetakSuratRujukanBalik'])->name('rujukan.cetak-balik');

    Route::get('/permintaan/{norawat}', [Pelayanan_Permintaan_Controller::class, 'show'])->name('permintaan.show');
    Route::post('/permintaan', [Pelayanan_Permintaan_Controller::class, 'store'])->name('permintaan.store');
    Route::put('/permintaan/{norawat}', [Pelayanan_Permintaan_Controller::class, 'update'])->name('permintaan.update');
    Route::get('/permintaan/cetak/{norawat}', [Pelayanan_Permintaan_Controller::class, 'cetak'])->name('permintaan.cetak');
});

// Alias tanpa prefix untuk kompatibilitas front-end lama
Route::middleware(['auth', 'verified'])->get('/rujukan/cetak/{norawat}', [Pelayanan_Rujukan_Controller::class, 'cetakSuratRujukan']);

Route::middleware(['auth', 'verified'])->prefix('keamanan')->as('keamanan.')->group(function () {
    Route::get('/audit-bundle', [Audit_Bundle_Controller::class, 'index'])->name('audit.index');
    Route::post('/audit-bundle', [Audit_Bundle_Controller::class, 'store'])->name('audit.store');
});

Route::middleware(['auth', 'verified', 'modul:stok_apotek'])->prefix('apotek')->as('apotek.')->group(function () {
    // Resep domain dengan gerbang keselamatan. Prefix dipisah agar tidak
    // bentrok dengan Apotek_Controller yang juga memakai awalan /apotek.
    Route::prefix('resep')->as('resep.')->group(function () {
        Route::get('/', [Resep_Controller::class, 'index'])->name('index');
        Route::get('/create', [Resep_Controller::class, 'create'])->name('create');
        Route::post('/', [Resep_Controller::class, 'store'])->name('store');
        Route::get('/{resep}', [Resep_Controller::class, 'show'])->name('show');
        Route::post('/{resep}/verifikasi', [Resep_Controller::class, 'verifikasi'])->name('verifikasi');
        Route::post('/{resep}/batal', [Resep_Controller::class, 'batalkan'])->name('batal');
    });
});

Route::middleware(['auth', 'verified'])->prefix('apotek')->as('apotek.')->group(function () {
    Route::get('/', [Apotek_Controller::class, 'index'])->name('index');
    Route::get('/pasien', [Apotek_Controller::class, 'searchPasien'])->name('pasien');
    Route::post('/add', [Apotek_Controller::class, 'apotekadd'])->name('add');

    // Stok Terbuka Routes
    Route::get('/stok-bhp', [Apotek_Controller::class, 'stokTerbukaBhpIndex'])->name('stok-terbuka-bhp.index');
    Route::post('/stok-terbuka', [Apotek_Controller::class, 'stokTerbukaStore'])->name('stok-terbuka.store');
    Route::put('/stok-terbuka/{id}', [Apotek_Controller::class, 'stokTerbukaUpdate'])->name('stok-terbuka.update');
    Route::post('/stok-terbuka/{id}/isi-ulang', [Apotek_Controller::class, 'stokTerbukaIsiUlang'])->name('stok-terbuka.isi-ulang');
    Route::delete('/stok-terbuka/{id}', [Apotek_Controller::class, 'stokTerbukaDestroy'])->name('stok-terbuka.destroy');

    Route::get('/stok-apotek', [Stok_Apotek_Controller::class, 'index'])->name('stok-apotek.index');
    Route::post('/stok-apotek', [Stok_Apotek_Controller::class, 'store'])->name('stok-apotek.store');

    // Copy Resep Viewer
    Route::get('/copy-resep-viewer', [Apotek_Controller::class, 'copyResepViewer'])->name('copy-resep-viewer');
    Route::post('/set-active-patient', [Apotek_Controller::class, 'setActivePatient'])->name('set-active-patient');

});

Route::middleware(['auth', 'verified'])->prefix('kasir')->as('kasir.')->group(function () {
    Route::get('/', [Kasir_Controller::class, 'index'])->name('index');
    Route::get('/pembayaran/{kode_faktur}', [Kasir_Controller::class, 'kasirPembayaran'])->name('pembayaran');
    Route::post('/add', [Kasir_Controller::class, 'kasiradd'])->name('add');
});

Route::middleware(['auth', 'verified'])->prefix('laporan')->as('laporan.')->group(function () {
    Route::get('/bor', [Bor_Controller::class, 'index'])->name('bor.index');
    Route::get('/antrian', [Laporan_Controller::class, 'pendataan_antrian'])->name('antrian');
    // removed print_antrian
    Route::post('/antrian/export', [Laporan_Controller::class, 'export_antrian'])->name('antrian.export');

    Route::get('/pendaftaran', [Laporan_Controller::class, 'pendataan_pendaftaran'])->name('pendaftaran');
    // removed print_pendaftaran
    Route::post('/pendaftaran/export', [Laporan_Controller::class, 'export_pendaftaran'])->name('pendaftaran.export');

    Route::get('/trend-pendaftaran', [Laporan_Controller::class, 'pendataan_trend_pendaftaran'])->name('trend-pendaftaran');
    Route::post('/trend-pendaftaran/export', [Laporan_Controller::class, 'export_trend_pendaftaran'])->name('trend-pendaftaran.export');
    Route::get('/top-icd10', [Laporan_Controller::class, 'top_icd10'])->name('top-icd10');
    Route::post('/top-icd10/export', [Laporan_Controller::class, 'export_top_icd10'])->name('top-icd10.export');
    Route::get('/top-icd10/medications', [Laporan_Controller::class, 'top_icd10'])->name('top-icd10.medications');

    Route::get('/icd-obat', [Laporan_Gudang_Obat_Controller::class, 'icd_obat'])->name('icd-obat');
    Route::get('/icd-obat/options', [Laporan_Gudang_Obat_Controller::class, 'icd_options'])->name('icd-obat.options');
    Route::get('/icd-obat/medications', [Laporan_Gudang_Obat_Controller::class, 'icd_obat_medications'])->name('icd-obat.medications');
    Route::post('/icd-obat/export', [Laporan_Gudang_Obat_Controller::class, 'export_icd_obat'])->name('icd-obat.export');

    Route::get('/dokter', [Laporan_Controller::class, 'pendataan_dokter'])->name('dokter');
    // removed print_dokter and print_dokter_detail
    Route::get('/dokter/export', [Laporan_Controller::class, 'export_dokter'])->name('dokter.export');

    Route::get('/perawat', [Laporan_Controller::class, 'pendataan_perawat'])->name('perawat');
    Route::post('/perawat/export', [Laporan_Controller::class, 'export_perawat'])->name('perawat.export');

    Route::get('/apotek', [Laporan_Controller::class, 'apotek'])->name('apotek');
    Route::post('/apotek/export', [Laporan_Controller::class, 'export_apotek'])->name('apotek.export');

    Route::get('/stok-penyesuaian', [Laporan_Controller::class, 'laporan_stok_penyesuaian'])->name('stok-penyesuaian');
    Route::post('/stok-penyesuaian/export', [Laporan_Controller::class, 'export_stok_penyesuaian'])->name('stok-penyesuaian.export');

    Route::get('/kasir', [Laporan_Controller::class, 'kasir'])->name('kasir');
    Route::post('/kasir/export', [Laporan_Controller::class, 'export_kasir'])->name('kasir.export');

    // API untuk ambil detail kasir per invoice (tempatkan sebelum route parameter)
    Route::get('/kasir-detail/data', [Laporan_Controller::class, 'kasir_detail_data'])->name('kasir-detail.data');

    // Pembelian
    Route::get('/pembelian', [Laporan_Controller::class, 'pembelian'])->name('pembelian');
    Route::post('/pembelian/export', [Laporan_Controller::class, 'export_pembelian'])->name('pembelian.export');

    // Pengeluaran Barang
    Route::get('/pengeluaran-barang', [Laporan_Controller::class, 'pengeluaran_barang'])->name('pengeluaran-barang');
    Route::post('/pengeluaran-barang/export', [Laporan_Controller::class, 'export_pengeluaran_barang'])->name('pengeluaran-barang.export');

    Route::prefix('gudang-obat')->as('gudang-obat.')->group(function () {
        Route::get('/kartu-stok', [Laporan_Gudang_Obat_Controller::class, 'kartu_stok'])->name('kartu-stok');
        Route::post('/kartu-stok/export', [Laporan_Gudang_Obat_Controller::class, 'export_kartu_stok'])->name('kartu-stok.export');
        Route::get('/obat-by-diagnosa', [Laporan_Gudang_Obat_Controller::class, 'obat_by_diagnosa'])->name('obat-by-diagnosa');
        Route::get('/obat-by-diagnosa/medications', [Laporan_Gudang_Obat_Controller::class, 'obat_by_diagnosa_medications'])->name('obat-by-diagnosa.medications');
        Route::post('/obat-by-diagnosa/export', [Laporan_Gudang_Obat_Controller::class, 'export_obat_by_diagnosa'])->name('obat-by-diagnosa.export');
        Route::get('/penerimaan-obat', [Laporan_Gudang_Obat_Controller::class, 'penerimaan_obat'])->name('penerimaan-obat');
        Route::post('/penerimaan-obat/export', [Laporan_Gudang_Obat_Controller::class, 'export_penerimaan_obat'])->name('penerimaan-obat.export');
        Route::get('/retur-rusak', [Laporan_Gudang_Obat_Controller::class, 'retur_rusak'])->name('retur-rusak');
        Route::post('/retur-rusak/export', [Laporan_Gudang_Obat_Controller::class, 'export_retur_rusak'])->name('retur-rusak.export');
        Route::get('/top-10', [Laporan_Gudang_Obat_Controller::class, 'top_10'])->name('top-10');
        Route::post('/top-10/export', [Laporan_Gudang_Obat_Controller::class, 'export_top_10'])->name('top-10.export');
    });

    Route::prefix('keuangan')->as('keuangan.')->group(function () {
        Route::get('/kas-harian', [Laporan_Keuangan_Controller::class, 'kas_harian'])->name('kas-harian');
        Route::post('/kas-harian/export', [Laporan_Keuangan_Controller::class, 'export_kas_harian'])->name('kas-harian.export');
        Route::get('/pemasukan', [Laporan_Keuangan_Controller::class, 'pemasukan'])->name('pemasukan');
        Route::post('/pemasukan/export', [Laporan_Keuangan_Controller::class, 'export_pemasukan'])->name('pemasukan.export');
        Route::get('/pengeluaran', [Laporan_Keuangan_Controller::class, 'pengeluaran'])->name('pengeluaran');
        Route::post('/pengeluaran/export', [Laporan_Keuangan_Controller::class, 'export_pengeluaran'])->name('pengeluaran.export');
        Route::get('/keuangan-klinik', [Laporan_Keuangan_Controller::class, 'keuangan_klinik'])->name('keuangan-klinik');
        Route::post('/keuangan-klinik/export', [Laporan_Keuangan_Controller::class, 'export_keuangan_klinik'])->name('keuangan-klinik.export');
    });
});

// Antrian route
// Route::get('/antrian', [Antrian_Controller::class, 'index']);
// Route::get('/antrian/loket', [Antrian_Controller::class, 'loket_antrian']);

// Loket Monitor Management (CRUD for configuring monitor lokets)
Route::middleware(['auth', 'verified'])->group(function () {
    // TODO: create/edit memakai halaman Inertia module/monitor/loket/form yang belum dibuat.
    // Halaman /loket memakai modal (router.post/put/delete), jadi route form tidak dipakai.
    // show juga dikecualikan karena controller tidak punya method show(); tanpa itu
    // /loket/create akan tertangkap route show dan menghasilkan 500.
    Route::resource('loket', LoketController::class)->except(['create', 'edit', 'show']);
});

// Monitor Display Routes (public display, no auth required)
// Route::get('/monitor/stream', [Monitor_Controller::class, 'stream_antrian'])->name('monitor.stream'); // Deprecated (Switched to Polling)
// TODO: Halaman Inertia module/antrian/loket_antrian belum dibuat.
// Route::get('/loket-antrian', [Monitor_Controller::class, 'tampilkan_antrian'])->name('monitor.index');
Route::get('/monitor/pendaftaran', [Monitor_Controller::class, 'monitorByCategory'])->defaults('category', 'pendaftaran')->name('monitor.pendaftaran');
Route::get('/monitor/perawat', [Monitor_Controller::class, 'monitorByCategory'])->defaults('category', 'perawat')->name('monitor.perawat');
Route::get('/monitor/dokter', [Monitor_Controller::class, 'monitorByCategory'])->defaults('category', 'dokter')->name('monitor.dokter');

// API routes untuk monitor antrian (hanya untuk tampilan, button panggil ada di halaman masing-masing)
// Data antrian untuk layar monitor. Membaca jumlah pasien yang menunggu dan
// selesai, jadi tidak boleh terbuka untuk anonim.
Route::middleware('auth')->prefix('api/antrian')->group(function () {
    Route::get('/data', [Monitor_Controller::class, 'ambil_data_antrian']);
    Route::get('/stats', [Monitor_Controller::class, 'ambil_statistik_antrian']);
    Route::post('/reset-daily', [Monitor_Controller::class, 'reset_antrian_harian']);
    Route::post('/panggil', [Monitor_Controller::class, 'panggil_antrian'])->name('antrian.panggil');
    Route::post('/panggil-ulang', [Monitor_Controller::class, 'panggil_ulang'])->name('antrian.panggil-ulang');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

// Test PDF routes
Route::prefix('test/pdf')->group(function () {
    Route::get('/rujukan-single', [TestPdfController::class, 'rujukanSingle']);
    Route::get('/rujukan-full', [TestPdfController::class, 'rujukanFull']);
});

// Tagihan: kunjungan wajib final sebelum tagihan; terkunci tidak dapat diubah.
// Gudang: master barang + pengeluaran BHP dengan ledger immutable.
// Tempat tidur: papan kosong dan penugasan atomik.

Route::middleware(['auth', 'verified', 'modul:gudang'])->prefix('gudang')->as('gudang.')->group(function () {
    Route::get('/barang', [GudangBarang_Controller::class, 'index'])->name('barang.index');
    Route::post('/barang', [GudangBarang_Controller::class, 'store'])->name('barang.store');
    Route::put('/barang/{gudang_barang}', [GudangBarang_Controller::class, 'update'])->name('barang.update');
    Route::post('/barang/keluarkan', [GudangBarang_Controller::class, 'keluarkan'])->name('barang.keluarkan');
    Route::get('/barang/{gudang_barang}/mutasi', [GudangBarang_Controller::class, 'mutasi'])->name('barang.mutasi');

    // Stok opname dengan state machine batal/proses/final.
    Route::get('/opname', [Opname_Controller::class, 'index'])->name('opname.index');
    Route::post('/opname', [Opname_Controller::class, 'store'])->name('opname.store');
    Route::get('/opname/{gudang_opname}', [Opname_Controller::class, 'show'])->name('opname.show');
    Route::post('/opname/{gudang_opname}/final', [Opname_Controller::class, 'finalkan'])->name('opname.final');
    Route::post('/opname/{gudang_opname}/batal', [Opname_Controller::class, 'batalkan'])->name('opname.batal');
});

Route::middleware(['auth', 'verified', 'modul:kasir'])->prefix('pembayaran')->as('pembayaran.')->group(function () {
    Route::get('/tagihan', [Tagihan_Controller::class, 'index'])->name('tagihan.index');
    Route::post('/tagihan/{tagihan}/rincian', [Tagihan_Controller::class, 'simpanRincian'])->name('tagihan.rincian');
    Route::post('/tagihan/{tagihan}/kunci', [Tagihan_Controller::class, 'kunci'])->name('tagihan.kunci');
});

// CPPT: konten final terkunci, koreksi lewat entri baru.
Route::middleware(['auth', 'verified'])->prefix('cppt')->as('cppt.')->group(function () {
    Route::get('/', [Cppt_Controller::class, 'index'])->name('index');
    Route::post('/', [Cppt_Controller::class, 'store'])->name('store');
    Route::put('/{cppt}', [Cppt_Controller::class, 'update'])->name('update');
    Route::post('/{cppt}/final', [Cppt_Controller::class, 'finalkan'])->name('final');
    Route::post('/{cppt}/verifikasi', [Cppt_Controller::class, 'verifikasi'])->name('verifikasi');
    Route::post('/{cppt}/koreksi', [Cppt_Controller::class, 'koreksi'])->name('koreksi');
    Route::delete('/{cppt}', [Cppt_Controller::class, 'destroy'])->name('destroy');
});

// Surat medis (N-99): satu tabel 5 jenis dengan detail wajib per jenis.
Route::middleware(['auth', 'verified'])->prefix('surat')->as('surat.')->group(function () {
    Route::get('/', [Surat_Controller::class, 'index'])->name('index');
    Route::post('/', [Surat_Controller::class, 'store'])->name('store');
});

// Skala penilaian (N-99): skor dihitung server, klien hanya mengirim komponen.
Route::middleware(['auth', 'verified'])->prefix('skala')->as('skala.')->group(function () {
    Route::get('/', [Penilaian_Controller::class, 'index'])->name('index');
    Route::post('/', [Penilaian_Controller::class, 'store'])->name('store');
});

// Dana kasir (N-50): piutang, deposit, dan virtual account.
Route::middleware(['auth', 'verified'])->prefix('dana')->as('dana.')->group(function () {
    Route::get('/', [Dana_Controller::class, 'index'])->name('index');

    Route::post('/piutang', [Dana_Controller::class, 'piutangStore'])->name('piutang.store');
    Route::post('/piutang/{piutang}/angsur', [Dana_Controller::class, 'piutangAngsur'])->name('piutang.angsur');
    Route::post('/piutang/{piutang}/batal', [Dana_Controller::class, 'piutangBatal'])->name('piutang.batal');

    Route::post('/deposit/setor', [Dana_Controller::class, 'depositSetor'])->name('deposit.setor');
    Route::post('/deposit/tarik', [Dana_Controller::class, 'depositTarik'])->name('deposit.tarik');

    Route::post('/va/terbit', [Dana_Controller::class, 'vaTerbit'])->name('va.terbit');
    Route::post('/va/{virtual_account}/terbayar', [Dana_Controller::class, 'vaTerbayar'])->name('va.terbayar');
    Route::post('/va/{virtual_account}/kadaluwarsa', [Dana_Controller::class, 'vaKedaluwarsakan'])->name('va.kedaluwarsa');
    Route::post('/va/{virtual_account}/batal', [Dana_Controller::class, 'vaBatal'])->name('va.batal');
});

// INA-CBG: grouping per tagihan terkunci (slice pertama, tanpa iDRG).
Route::middleware(['auth', 'verified'])->prefix('inacbg')->as('inacbg.')->group(function () {
    Route::get('/grouping', [Grouping_Controller::class, 'index'])->name('grouping.index');
    Route::post('/grouping', [Grouping_Controller::class, 'store'])->name('grouping.store');
});

// Pemantau antrean Satu Sehat (operasional saat kredensial datang).
Route::middleware(['auth', 'verified'])->prefix('satu-sehat')->as('satu-sehat.')->group(function () {
    Route::get('/antrean', [PemantauSatuSehat_Controller::class, 'index'])->name('antrean.index');
    Route::post('/antrean/{kemkes_sinkron}/kirim', [PemantauSatuSehat_Controller::class, 'kirim'])->name('antrean.kirim');
});

// Berkas klaim JKN bulanan: himpun, kirim, diterima.
Route::middleware(['auth', 'verified'])->prefix('berkas-klaim')->as('berkas-klaim.')->group(function () {
    Route::get('/', [Berkas_Klaim_Controller::class, 'index'])->name('index');
    Route::post('/himpun', [Berkas_Klaim_Controller::class, 'himpun'])->name('himpun');
    Route::post('/{berkas}/dikirim', [Berkas_Klaim_Controller::class, 'tandaiDikirim'])->name('dikirim');
    Route::post('/{berkas}/diterima', [Berkas_Klaim_Controller::class, 'tandaiDiterima'])->name('diterima');
});

// Triase IGD: skor GCS dan tingkat triase dihitung server.
Route::middleware(['auth', 'verified'])->prefix('igd')->as('igd.')->group(function () {
    Route::get('/triase', [Triase_Controller::class, 'index'])->name('triase.index');
    Route::post('/triase', [Triase_Controller::class, 'store'])->name('triase.store');
    Route::get('/triase/{triase}', [Triase_Controller::class, 'show'])->name('triase.show');
});

Route::middleware(['auth', 'verified', 'modul:laboratorium'])
    ->prefix('pelayanan-penunjang')
    ->as('pelayanan-penunjang.')
    ->group(function () {
        Route::get('/laboratorium', [Laboratorium_Controller::class, 'index'])->name('laboratorium');
        Route::get('/laboratorium/create', [Laboratorium_Controller::class, 'create'])->name('laboratorium.create');
        Route::post('/laboratorium', [Laboratorium_Controller::class, 'store'])->name('laboratorium.store');
        Route::get('/laboratorium/{laboratorium}', [Laboratorium_Controller::class, 'show'])->name('laboratorium.show');
        Route::put('/laboratorium/{laboratorium}/status', [Laboratorium_Controller::class, 'ubahStatus'])->name('laboratorium.status');
        Route::post('/laboratorium/{laboratorium}/item/{item}/hasil', [Laboratorium_Controller::class, 'simpanHasil'])->name('laboratorium.hasil.simpan');
        Route::post('/laboratorium/{laboratorium}/hasil/{hasil}/final', [Laboratorium_Controller::class, 'finalkan'])->name('laboratorium.hasil.final');
        Route::get('/laboratorium-parameter', [Laboratorium_Controller::class, 'parameter'])->name('laboratorium.parameter');

        // Pengelolaan master parameter dan rentang rujukan.
        Route::prefix('laboratorium-master')->as('laboratorium.master.')->group(function () {
            Route::get('/', [MasterParameterLab_Controller::class, 'index'])->name('index');
            Route::post('/parameter', [MasterParameterLab_Controller::class, 'store'])->name('parameter.store');
            Route::put('/parameter/{parameter}', [MasterParameterLab_Controller::class, 'update'])->name('parameter.update');
            Route::delete('/parameter/{parameter}', [MasterParameterLab_Controller::class, 'destroy'])->name('parameter.destroy');
            Route::post('/rentang', [MasterParameterLab_Controller::class, 'simpanRentang'])->name('rentang.store');
            Route::put('/rentang/{rentang}', [MasterParameterLab_Controller::class, 'ubahRentang'])->name('rentang.update');
            Route::delete('/rentang/{rentang}', [MasterParameterLab_Controller::class, 'hapusRentang'])->name('rentang.destroy');
            Route::post('/rentang/{rentang}/verifikasi', [MasterParameterLab_Controller::class, 'verifikasiRentang'])->name('rentang.verifikasi');
            Route::delete('/rentang/{rentang}/verifikasi', [MasterParameterLab_Controller::class, 'cabutVerifikasiRentang'])->name('rentang.verifikasi.cabut');
        });

        // Radiologi: order dan bacaan radiolog.
        Route::prefix('radiologi')->as('radiologi.')->group(function () {
            Route::get('/', [OrderRadiologi_Controller::class, 'index'])->name('index');
            Route::get('/create', [OrderRadiologi_Controller::class, 'create'])->name('create');
            Route::post('/', [OrderRadiologi_Controller::class, 'store'])->name('store');
            Route::get('/{radiologi}', [OrderRadiologi_Controller::class, 'show'])->name('show');
            Route::post('/{radiologi}/verifikasi', [OrderRadiologi_Controller::class, 'verifikasi'])->name('verifikasi');
            Route::post('/{radiologi}/baca', [OrderRadiologi_Controller::class, 'baca'])->name('baca');
            Route::post('/{radiologi}/batal', [OrderRadiologi_Controller::class, 'batalkan'])->name('batal');
        });

        // TODO: Halaman Inertia Radiologi belum dibuat.
        // Route::get('/radiologi', [Pelayanan_Radiologi_Controller::class, 'index'])->name('radiologi');
    });

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/health.php';
