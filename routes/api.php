<?php

use App\Http\Controllers\Api\Gudang_Klinik_Controller;
use App\Http\Controllers\Api\WebSocketController;
use App\Http\Controllers\GudangUtama\Gudang_utama_Controller;
use App\Http\Controllers\Module\Apotek\Apotek_Controller;
use App\Http\Controllers\Module\Gudang\Daftar_Permintaan_Barang_Controller;
use App\Http\Controllers\Module\Gudang\Pengeluaran_Barang_Controller;
use App\Http\Controllers\Module\Gudang\Permintaan_Barang_Controller;
use App\Http\Controllers\Module\Gudang\Stok_Obat_Klinik_Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\MJKN_Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Pcare_Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Satu_Sehat_Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Ws_Pcare_Controller;
use App\Http\Controllers\Module\Kasir\Kasir_Controller;
use App\Http\Controllers\Module\Master\Data\Gudang\Daftar_Barang_Controller;
use App\Http\Controllers\Module\Master\Data\Gudang\Satuan_Barang_Controller;
use App\Http\Controllers\Module\Master\Data\Gudang\Setting_Harga_Jual_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Icd10_Controller;
use App\Http\Controllers\Module\Master\Data\Medis\Penggunaan_Obat_Controller;
use App\Http\Controllers\Module\Pasien\PasienController;
use App\Http\Controllers\Module\Pelayanan\Pelayanan_Permintaan_Controller;
use App\Http\Controllers\Module\Pelayanan\Pelayanan_Rujukan_Controller;
use App\Http\Controllers\Module\Pelayanan\Pelayanan_So_Perawat_Controller;
use App\Http\Controllers\Module\Pelayanan\Pelayanan_Soap_Bidan_Controller;
use App\Http\Controllers\Module\Pelayanan\Pelayanan_Soap_Dokter_Controller;
use App\Http\Controllers\Module\Pelayanan\PelayananController;
use App\Http\Controllers\Module\Pembelian\Pembelian_Controller;
use App\Http\Controllers\Module\Pendaftaran\Pendaftaran_Controller;
use App\Http\Controllers\Module\SDM\Dokter_Controller;
use App\Http\Controllers\Settings\LicenseController;
use App\Http\Controllers\Settings\Web_Setting_Controller;
use App\Http\Controllers\Triase\SkorVital_Controller;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/get_poli', [Pcare_Controller::class, 'get_poli']);
    Route::get('/get_alergi/{kode}', [Pcare_Controller::class, 'get_alergi']);
    Route::get('/get_diagnosa/{kode}', [Pcare_Controller::class, 'get_diagnosa']);
    Route::get('/get_sarana', [Pcare_Controller::class, 'get_sarana']);
    Route::get('/get_spesialis', [Pcare_Controller::class, 'get_spesialis']);
    Route::get('/get_sub_spesialis/{kode}', [Pcare_Controller::class, 'get_sub_spesialis']);
    Route::get('/get_peserta/{no}', [Pcare_Controller::class, 'get_peserta']);
    Route::get('/get_dokter', [Pcare_Controller::class, 'get_dokter']);
    Route::get('/get_kesadaran', [Pcare_Controller::class, 'get_kesadaran']);
    Route::get('/get_riwayat_rujukan/{data}', [Pcare_Controller::class, 'get_riwayat_rujukan']);
    // Proxy rujukan ke BPJS Pcare - internal, wajib login
    Route::middleware('auth')->group(function () {
        Route::post('/add_rujukan', [Pcare_Controller::class, 'add_rujukan']);
        Route::put('/update_rujukan', [Pcare_Controller::class, 'update_rujukan']);
        Route::delete('/delete_rujukan/{data}', [Pcare_Controller::class, 'delete_rujukan']);
    });
    Route::get('/get_skirining/{no_kartu}', [Pcare_Controller::class, 'get_skirining']);
    Route::get('/get_rekap_skirining', [Pcare_Controller::class, 'get_rekap_skirining']);
    Route::get('/get_skirining_prolanis_dm/{no_kartu}', [Pcare_Controller::class, 'get_skirining_prolanis_dm']);
    Route::get('/get_skirining_prolanis_ht/{no_kartu}', [Pcare_Controller::class, 'get_skirining_prolanis_ht']);

    Route::get('/get_dokter_ws/{kode_poli}/{tanggal}', [Ws_Pcare_Controller::class, 'get_dokter']);
    // Pelayanan utility
    Route::get('/get-dokter-by-poli/{poliId}', [PelayananController::class, 'getDokterByPoli']);

    Route::get('/get_token', [Satu_Sehat_Controller::class, 'tokenStatus']);

    Route::get('/get_kfa_obat/{type}/{nama}', [Satu_Sehat_Controller::class, 'get_kfa_obat']);
    Route::get('/get_peserta_satu_sehat/{nik}', [Satu_Sehat_Controller::class, 'get_peserta']);
    Route::get('/get_practitioner_satu_sehat/{nik}', [Satu_Sehat_Controller::class, 'get_practitioner']);
    Route::get('/get_location', [Satu_Sehat_Controller::class, 'get_location']);

    // API untuk Setting Harga Jual (tanpa CSRF, sementara tanpa auth untuk test)
    Route::get('/setting-harga-jual/get-settings', [Setting_Harga_Jual_Controller::class, 'getSettings']);
    Route::post('/setting-harga-jual', [Setting_Harga_Jual_Controller::class, 'store']);
    Route::post('/setting-harga-jual-utama', [Setting_Harga_Jual_Controller::class, 'storeUtama']);
    Route::post('/setting-harga-jual/sync-from-utama', [Setting_Harga_Jual_Controller::class, 'syncFromUtama']);

    // API master data
    Route::prefix('master')->group(function () {
        Route::get('/pasien', [Pendaftaran_Controller::class, 'getPasienList']);
        Route::get('/poli', [Pendaftaran_Controller::class, 'getPoliList']);
        Route::get('/penjamin', [Pendaftaran_Controller::class, 'getPenjaminList']);
        Route::post('/dokter/by-poli', [Pendaftaran_Controller::class, 'getDokterByPoli']);
        Route::get('/hari', [Pendaftaran_Controller::class, 'getHariList']);
        Route::get('/dokter-available', [Dokter_Controller::class, 'getAvailable']);
        Route::get('/pasien/search', [Pendaftaran_Controller::class, 'searchPasien']);
    });

    // API pendaftaran
    Route::prefix('pendaftaran')->middleware('auth')->group(function () {
        Route::get('/master-data', [Pendaftaran_Controller::class, 'getMasterData']);
        Route::post('/', [Pendaftaran_Controller::class, 'store']);
        Route::post('/hadir', [Pendaftaran_Controller::class, 'pendaftaranhadir']);
        Route::post('/dokter/update', [Pendaftaran_Controller::class, 'updateDokter']);
        Route::get('/data', [Pendaftaran_Controller::class, 'getData']);

        // Finalisasi kunjungan: titik seluruh aturan keselamatan obat ditegakkan.
        Route::get('/{pendaftaran}/periksa-final', [Pendaftaran_Controller::class, 'periksaFinalisasi']);
        Route::post('/{pendaftaran}/final', [Pendaftaran_Controller::class, 'finalkan']);
        Route::post('/{pendaftaran}/batal-final', [Pendaftaran_Controller::class, 'batalFinalkan']);
    });

    // API skor tanda vital: GCS dan interpretasi EWSS/PEWSS dihitung server.
    Route::prefix('skor-vital')->middleware('auth')->group(function () {
        Route::get('/gcs', [SkorVital_Controller::class, 'gcs']);
        Route::get('/interpretasi', [SkorVital_Controller::class, 'interpretasi']);
    });

    // API pelayanan
    Route::prefix('pelayanan')->group(function () {
        // Konfirmasi hadir (akan menaikkan status_daftar ke 1 jika masih 0).
        Route::get('/hadir/{norawat}', [Pelayanan_So_Perawat_Controller::class, 'hadirPasien']);
        // Tandai pendaftaran selesai (status_daftar = 2)
        // TODO: PelayananController tidak punya method selesaiDaftar(). Tidak ada pemanggil dari frontend.
        // Route::post('/selesai-daftar/{norawat}', [PelayananController::class, 'selesaiDaftar']);
        // Hadir dokter dan selesai dokter
        Route::get('/hadir-dokter/{norawat}', [PelayananController::class, 'hadirDokter']);
        Route::post('/selesai-dokter/{norawat}', [Pelayanan_Soap_Dokter_Controller::class, 'selesaiPasien']);
        Route::post('/setengah-selesai-dokter/{norawat}', [Pelayanan_Soap_Dokter_Controller::class, 'setengahSelesaiPasien']);

        // Hadir bidan dan selesai bidan (menggunakan controller bidan tapi dengan logika dokter)
        Route::get('/hadir-bidan/{norawat}', [Pelayanan_Soap_Bidan_Controller::class, 'hadirBidan']);
        Route::post('/selesai-bidan/{norawat}', [Pelayanan_Soap_Bidan_Controller::class, 'selesaiPasien']);
        Route::post('/setengah-selesai-bidan/{norawat}', [Pelayanan_Soap_Bidan_Controller::class, 'setengahSelesaiPasien']);

        // CPPT Timeline
        Route::get('/cppt/timeline/{nomor_rm}', [PelayananController::class, 'getCpptTimeline']);

        // Batalkan pelayanan dan hapus data terkait
        Route::delete('/batal/{norawat}', [PelayananController::class, 'batalPelayanan']);
    });

    // API permintaan cetak
    Route::prefix('pelayanan/permintaan')->group(function () {
        Route::get('/cetak-data/{norawat}', [Pelayanan_Permintaan_Controller::class, 'getCetakData']);
        Route::post('/mark-printed/{id}', [Pelayanan_Permintaan_Controller::class, 'markAsPrinted']);
        Route::delete('/delete-cetak/{id}', [Pelayanan_Permintaan_Controller::class, 'deleteCetakData']);
        Route::post('/store', [Pelayanan_Permintaan_Controller::class, 'storeApi']);
    });

    Route::post('/pembelian/generate-faktur', [Pembelian_Controller::class, 'generateFakturPembelian']);
    Route::post('/pembelian/generate-inventaris', [Pembelian_Controller::class, 'generatePembelianInventaris']);
    Route::post('/pengeluaran-barang/generate-kode', [Pengeluaran_Barang_Controller::class, 'generateKode']);
    Route::get('/pembelians', [Pengeluaran_Barang_Controller::class, 'getPembelians']);
    Route::get('/pembelian-details', [Pengeluaran_Barang_Controller::class, 'getPembelianDetails']);

    Route::get('/barang/list', [Daftar_Barang_Controller::class, 'list']);

    // Kasir API Routes
    Route::prefix('kasir')->group(function () {
        Route::get('/pdf/{kode_faktur}', [Kasir_Controller::class, 'generatePdf']);
        Route::post('/previewData', [Kasir_Controller::class, 'previewData']);
    });

    // Daftar Barang Sync Routes
    Route::prefix('daftar-barang-sync')->group(function () {
        Route::get('/status', [Daftar_Barang_Controller::class, 'getSyncStatus']);
        Route::post('/apply', [Daftar_Barang_Controller::class, 'applySync']);
        Route::post('/sync-all', [Daftar_Barang_Controller::class, 'syncAllToRedis']);
        Route::post('/clear', [Daftar_Barang_Controller::class, 'clearSync']);
        Route::get('/redis-data', [Daftar_Barang_Controller::class, 'getFromRedis']);
        Route::get('/recent-actions', [Daftar_Barang_Controller::class, 'getRecentActions']);
        Route::post('/sync-from-gudang-utama', [Daftar_Barang_Controller::class, 'syncDaftarBarang']);
    });

    // Test route
    Route::get('/test-setting', function () {
        return response()->json(['status' => 'API is working', 'time' => now()]);
    });

    // WebSocket API Routes
    Route::prefix('websocket')->group(function () {
        Route::get('/permintaan-barang', [WebSocketController::class, 'getPermintaanBarangRealtime']);
        Route::get('/notification-count', [WebSocketController::class, 'getNotificationCount']);
        Route::get('/connection-status', [WebSocketController::class, 'getConnectionStatus']);
    });

    // Web Settings API Routes
    Route::prefix('web-settings')->group(function () {
        Route::get('/show', [Web_Setting_Controller::class, 'show']);
        Route::post('/update', [Web_Setting_Controller::class, 'update']);
        Route::post('/toggle', [Web_Setting_Controller::class, 'updateToggle']);
        Route::get('/toggle-states', [Web_Setting_Controller::class, 'getToggleStates']);
        Route::post('/set-satusehat', [Web_Setting_Controller::class, 'set_satusehat']);
        Route::post('/set-bpjs', [Web_Setting_Controller::class, 'set_bpjs']);
        Route::post('/set-active-gudang', [Web_Setting_Controller::class, 'setActiveGudangUtama']);
        Route::post('/reset-active-gudang', [Web_Setting_Controller::class, 'resetActiveGudangUtama']);
    });

    // License API Routes
    Route::prefix('license')->group(function () {
        Route::get('/show', [LicenseController::class, 'show']);
        Route::post('/update', [LicenseController::class, 'update']);

        // Endpoint untuk server license mengupdate data (protected dengan API key)
        Route::post('/update-from-server', [LicenseController::class, 'updateFromServer'])
            ->middleware('license.api');
    });

    Route::prefix('permintaan-barang')->group(function () {
        Route::get('/get-last-kode', [Permintaan_Barang_Controller::class, 'getLastKode']);
        Route::get('/{kode_request}', [Permintaan_Barang_Controller::class, 'getDetail']);
        Route::get('/get-detail/{kode_request}', [Permintaan_Barang_Controller::class, 'getDetailKonfirmasi']);
        Route::post('/terima-item', [Permintaan_Barang_Controller::class, 'terimaItem'])->name('api.permintaan-barang.terima-item');
        Route::post('/tolak-item', [Permintaan_Barang_Controller::class, 'tolakItem'])->name('api.permintaan-barang.tolak-item');
        Route::post('/terima-data', [Permintaan_Barang_Controller::class, 'terimaData'])->name('api.permintaan-barang.terima-data');
        Route::post('/tolak-data/{id?}', [Permintaan_Barang_Controller::class, 'tolakData'])->name('api.permintaan-barang.tolak-data');
    });

    Route::prefix('daftar-permintaan-barang')->group(function () {
        Route::get('/get-detail/{kode_request}', [Daftar_Permintaan_Barang_Controller::class, 'getDetail']);

        Route::post('/proses-permintaan', [Daftar_Permintaan_Barang_Controller::class, 'prosesPermintaan']);
        Route::post('/konfirmasi', [Daftar_Permintaan_Barang_Controller::class, 'konfirmasi']);
        Route::get('/get-harga-dasar/{kode_obat}', [Daftar_Permintaan_Barang_Controller::class, 'getHargaDasar']);

        Route::get('/get-stok/{kode_obat}', [Daftar_Permintaan_Barang_Controller::class, 'getStok']);
    });

    // Apotek API Routes
    Route::prefix('apotek')->group(function () {
        Route::post('/kodeFaktur', [Apotek_Controller::class, 'getKodeFaktur']);
        Route::get('/BeliBebas', [Apotek_Controller::class, 'getBeliBebas']);
        Route::get('/KodeFakturBeliBebas', [Apotek_Controller::class, 'getKodeFakturBeliBebas']);
        Route::post('/kodeObat', [Apotek_Controller::class, 'getKodeObat']);
        Route::post('/hargaBebas', [Apotek_Controller::class, 'hargaBebas']);
        Route::match(['get', 'post'], '/print-resep', [Apotek_Controller::class, 'printResep']);
        Route::post('/generate-pdf-with-signature', [Apotek_Controller::class, 'generatePdfWithSignature']);
    });

    Route::get('/get-subspesialis/{id}', [Pelayanan_Rujukan_Controller::class, 'getSubSpesialis']);
    Route::get('/icd10/list', [Icd10_Controller::class, 'getList']);
    Route::get('/icd10/{kode}/rules', [Icd10_Controller::class, 'getRules']);

    // API for medicine stock
    Route::get('/obat/tersedia', [Stok_Obat_Klinik_Controller::class, 'getObatTersedia']);
    Route::get('/obat/instruksi', [Stok_Obat_Klinik_Controller::class, 'getInstruksiObat']);
    Route::get('/obat/satuan', [Stok_Obat_Klinik_Controller::class, 'getSatuanBarang']);

    // API for master data dropdowns
    Route::get('/master/penggunaan-obat', [Penggunaan_Obat_Controller::class, 'getList']);
    Route::get('/master/satuan-barang', [Satuan_Barang_Controller::class, 'getList']);

    Route::post('/pasien/get-patient-data-pdf', [PasienController::class, 'getPatientDataForPdf']);
    Route::post('/pasien/save-pdf-to-server', [PasienController::class, 'savePdfToServer']);
    Route::post('/pasien/update-gen-const', [PasienController::class, 'updateGenConst']);

});

// Endpoint berbagi data antar klinik. Sengaja tidak memakai middleware auth:
// pemanggil adalah instalasi lain yang/presentation Bearer di luar sesi. Kode
// klinik pada web_settings menjadi satu-satunya penjaga saat ini.
Route::get('/pasien/shared', [PasienController::class, 'shared']);

Route::prefix('m_jkn')->group(function () {
    Route::get('/token', [MJKN_Controller::class, 'get_token']);
    Route::post('/get_antrian', [MJKN_Controller::class, 'post_antrian']);
    Route::get('/status_antrian/{kode_poli}/{tgl}', [MJKN_Controller::class, 'get_status_antrian']);
    Route::get('/sisa_antrian/{noka}/{kode_poli}/{tgl_periksa}', [MJKN_Controller::class, 'get_sisa_antrian']);
    Route::put('/batalkan_antrian', [MJKN_Controller::class, 'batalkan_antrian']);
    Route::post('/set_pasien_baru', [MJKN_Controller::class, 'set_pasien_baru']);
});

Route::prefix('pelayanan-rujukan')->group(function () {
    Route::get('/get-faskes-rujukan-subspesialis', [Pelayanan_Rujukan_Controller::class, 'pcareFaskesRujukanSubspesialis']);
    Route::get('/get-faskes-rujukan-khusus', [Pelayanan_Rujukan_Controller::class, 'pcareFaskesRujukanKhusus']);
    Route::get('/get-faskes-rujukan-khusus-subspesialis', [Pelayanan_Rujukan_Controller::class, 'pcareFaskesRujukanKhususSubspesialis']);
});

// API Gudang Utama - Protected dengan middleware verifikasi API key
Route::prefix('gudang-utama')->middleware('gudang.api')->group(function () {
    Route::get('/stok/{kode_obat}', [Gudang_utama_Controller::class, 'getStok']);
    Route::get('/info-barang/{kode_obat}', [Gudang_utama_Controller::class, 'getInfoBarang']);
    Route::post('/sync-stok', [Gudang_utama_Controller::class, 'syncStok']);
    Route::post('/update-stok', [Gudang_utama_Controller::class, 'updateStok']);
    Route::post('/permintaan-barang', [Gudang_utama_Controller::class, 'permintaan_barang']);
    Route::post('/update-status-permintaan', [Gudang_utama_Controller::class, 'updateStatusPermintaan']);
    Route::get('/harga-jual', [Gudang_utama_Controller::class, 'getHargaJual']);
    Route::get('/daftar-barang', [Gudang_utama_Controller::class, 'getDaftarBarang']);
});

// Integrasi eksternal: validasi X-Gudang-API-Key dilakukan di dalam controller,
// bukan lewat middleware auth sesi. Jangan tambahkan auth di sini.
Route::prefix('gudang-klinik')->group(function () {
    Route::post('/konfirmasi-permintaan', [Gudang_Klinik_Controller::class, 'konfirmasi_permintaan']);
    // TODO: Gudang_Klinik_Controller tidak punya method respon_permintaan(). Tidak ada pemanggil dari frontend.
    // Route::post('/respon-permintaan', [Gudang_Klinik_Controller::class, 'respon_permintaan']);
    Route::post('/proses-permintaan-klinik', [Gudang_Klinik_Controller::class, 'proses_permintaan_klinik']);
});
