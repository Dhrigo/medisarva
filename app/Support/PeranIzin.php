<?php

namespace App\Support;

/**
 * Pemetaan peran ke izin granular.
 *
 * Logika ini sengaja dipisah dari seeder supaya dapat diuji tanpa database.
 * SIMGOS memakai kode angka di level menu (mis. `110402`) sehingga aturan akses
 * tidak bisa ditinjau tanpa melihat tabel `aplikasi.modules`; Apps Klinik memakai
 * nama bermakna agar aturan tersebut dapat dibaca langsung pada kode.
 */
final class PeranIzin
{
    /**
     * Izin yang tersedia pada setiap domain.
     *
     * @var array<string, list<string>>
     */
    public const DOMAIN = [
        'pasien' => ['view', 'create', 'update', 'lock'],
        'pendaftaran' => ['view', 'create', 'update', 'cancel', 'final'],
        'pelayanan' => ['view', 'soap_dokter', 'soap_bidan', 'so_perawat', 'resep', 'triase', 'kunjungan_final', 'kunjungan_batal_final', 'skala_view', 'skala_create'],
        'surat' => ['view', 'terbitkan'],
        'lab' => ['order', 'order_batal', 'hasil_view', 'hasil_create', 'hasil_update', 'hasil_final', 'hasil_batal_final', 'hasil_view_all', 'nilai_kritis', 'parameter_view', 'parameter_manage', 'rentang_verify'],
        'radiologi' => ['order', 'order_batal', 'hasil_view', 'hasil_create', 'hasil_final', 'hasil_batal_final', 'viewer', 'verifikasi', 'baca'],
        'apotek' => ['view', 'resep_create', 'resep_batal', 'resep_verify', 'resep_bypass', 'stok_view', 'stok_create', 'retur', 'margin'],
        'kasir' => ['view', 'transaksi', 'batal', 'deposit', 'kembalian_deposit', 'diskon', 'diskon_dokter', 'piutang_create', 'piutang_lunasi', 'edc', 'transfer', 'virtual_account'],
        'tagihan' => ['view', 'create', 'update', 'batal', 'gabung', 'split', 'subsidi'],
        'gudang' => ['view', 'barang', 'kategori', 'satuan', 'penerimaan', 'penerimaan_batal', 'pengembalian', 'pengiriman', 'permintaan', 'opname', 'opname_final', 'stok_minimum'],
        'inventory' => ['view', 'barang', 'penerimaan', 'pengembalian', 'opname', 'opname_final'],
        'sdm' => ['view', 'pegawai', 'dokter', 'perawat', 'bidan', 'staff', 'lisensi', 'payroll'],
        'master_data' => ['view', 'medis', 'umum', 'barang', 'tarif', 'kelas', 'ruangan', 'referensi'],
        'laporan' => ['view', 'pendapatan', 'pelayanan', 'stok', 'laboratorium', 'radiologi', 'rawat_inap', 'kas_harian'],
        'bridging_bpjs' => ['peserta_view', 'rujukan_create', 'rujukan_view', 'sep', 'monitoring'],
        'bridging_satusehat' => ['view', 'send', 'sinkronisasi', 'mapping'],
        'inacbg' => ['view', 'grouping', 'hasil_grouping', 'katalog', 'mapping'],
        'berkas_klaim' => ['view', 'kelengkapan', 'dokumen_create', 'submit'],
        'lis' => ['view', 'mapping', 'parameter', 'vendor', 'log'],
        'rawat_inap' => ['view', 'planning', 'permintaan_tempat_tidur', 'pengkjian', 'discharge_planning', 'rekonsiliasi', 'mutasi', 'kamar'],
        'bedah' => ['view', 'operasi_create', 'operasi_update', 'operasi_batal', 'pelaksana', 'laporan_operasi', 'implant'],
        'anastesi' => ['view', 'persiapan', 'pra_anastesi', 'protokol'],
        'obstetri' => ['view', 'pemeriksaan', 'kelahiran', 'persalinan', 'nifas'],
        'kipi' => ['view', 'create', 'verifikasi'],
        'audit_keselamatan' => ['view', 'create'],
        'sep' => ['view', 'terbit', 'update', 'hapus'],
        'visite' => ['view', 'catat'],
        'depo' => ['view', 'kelola', 'distribusi'],
        'layanan_khusus' => ['view', 'kelola'],
        'cssd' => ['view', 'kelola'],
        'bank_darah' => ['view', 'kelola'],
        'jenazah' => ['view', 'kelola'],
        'ambulance' => ['view', 'kelola'],
        'laundry' => ['view', 'kelola'],
        'sirs' => ['view', 'susun', 'kirim'],
        'billing' => ['view', 'gabung', 'kunci'],
        'kia' => ['view', 'create', 'update'],
        'kb' => ['view', 'create', 'update'],
        'imunisasi' => ['view', 'create', 'jadwal'],
        'gizi' => ['view', 'create', 'timbang'],
        'kesling' => ['view', 'create'],
        'surveilans' => ['view', 'create', 'alert'],
        'spm' => ['view', 'susun'],
        'pis_pk' => ['view', 'create', 'hitung'],
        'radioterapi' => ['view', 'create', 'jadwal'],
        'residensi' => ['view', 'create', 'verifikasi'],
        'forensik' => ['view', 'create'],
        'transplantasi' => ['view', 'create'],
        'penelitian' => ['view', 'create'],
        'asuhan_keperawatan' => ['view', 'create', 'update', 'implementasi', 'verifikasi', 'indikator'],
        'settings' => ['view', 'update', 'fasilitas', 'modul', 'role', 'permission', 'audit_log'],
    ];

    /**
     * Izin milik setiap peran. `*` berarti seluruh aksi pada domain tersebut.
     *
     * Bentuk nilai `['*']` tanpa kunci domain berarti seluruh domain.
     *
     * @var array<string, array<int|string, list<string>>>
     */
    public const PERAN = [
        'Admin' => ['*'],

        'Pendaftaran' => [
            'pasien' => ['view', 'create', 'update', 'lock'],
            'pendaftaran' => ['*'],
            'pelayanan' => ['view', 'triase'],
            'kasir' => ['view', 'deposit'],
            'tagihan' => ['view'],
            'laporan' => ['view', 'pelayanan'],
            'sep' => ['view', 'terbit'],
        ],

        'Dokter' => [
            'pasien' => ['view'],
            'pendaftaran' => ['view'],
            'pelayanan' => ['*'],
            'surat' => ['*'],
            'lab' => ['order', 'order_batal', 'hasil_view'],
            'radiologi' => ['order', 'order_batal', 'hasil_view', 'viewer'],
            'apotek' => ['view', 'resep_create', 'resep_batal', 'resep_verify'],
            'rawat_inap' => ['view', 'planning', 'discharge_planning', 'rekonsiliasi', 'mutasi'],
            'bedah' => ['view', 'operasi_create', 'operasi_update', 'pelaksana', 'laporan_operasi', 'implant'],
            'anastesi' => ['view'],
            'obstetri' => ['*'],
            'kipi' => ['view', 'create'],
            'audit_keselamatan' => ['view', 'create'],
            'berkas_klaim' => ['view', 'dokumen_create'],
            'inacbg' => ['view', 'grouping'],
            'sep' => ['view'],
            'visite' => ['*'],
            'kia' => ['view'],
            'kb' => ['view'],
            'imunisasi' => ['view'],
            'gizi' => ['view'],
            'radioterapi' => ['*'],
            'residensi' => ['*'],
            'forensik' => ['*'],
            'transplantasi' => ['view', 'create'],
            'penelitian' => ['*'],
        ],

        'Bidan' => [
            'pasien' => ['view'],
            'pendaftaran' => ['view'],
            'pelayanan' => ['view', 'soap_bidan', 'triase', 'skala_view', 'skala_create'],
            'surat' => ['*'],
            'lab' => ['order', 'hasil_view'],
            'radiologi' => ['order', 'hasil_view'],
            'apotek' => ['view', 'resep_create'],
            'obstetri' => ['*'],
            'rawat_inap' => ['view'],
            'kipi' => ['view', 'create'],
            'visite' => ['view'],
            'kia' => ['*'],
            'kb' => ['*'],
            'imunisasi' => ['*'],
            'gizi' => ['view'],
        ],

        'Perawat' => [
            'pasien' => ['view'],
            'pendaftaran' => ['view'],
            'pelayanan' => ['view', 'so_perawat', 'triase', 'skala_view', 'skala_create'],
            'rawat_inap' => ['view', 'pengkjian', 'discharge_planning', 'rekonsiliasi', 'mutasi', 'kamar'],
            'asuhan_keperawatan' => ['*'],
            'kipi' => ['view'],
            'audit_keselamatan' => ['view', 'create'],
            'visite' => ['view'],
            'layanan_khusus' => ['view'],
            'jenazah' => ['view', 'kelola'],
            'kia' => ['view'],
            'imunisasi' => ['view', 'create'],
            'gizi' => ['view', 'create', 'timbang'],
            'surveilans' => ['view', 'create'],
            'pis_pk' => ['view', 'create'],
        ],

        'Apoteker' => [
            'pasien' => ['view'],
            'pelayanan' => ['view', 'resep'],
            'apotek' => ['*'],
            'gudang' => ['view', 'barang', 'stok_minimum', 'permintaan'],
            'depo' => ['*'],
        ],

        'Lab' => [
            'pasien' => ['view'],
            'pendaftaran' => ['view'],
            'lab' => ['*'],
            'lis' => ['*'],
            'berkas_klaim' => ['view', 'dokumen_create'],
            'bank_darah' => ['*'],
        ],

        'Radiografer' => [
            'pasien' => ['view'],
            'pendaftaran' => ['view'],
            'radiologi' => ['*'],
            'berkas_klaim' => ['view', 'dokumen_create'],
        ],

        'Kasir' => [
            'pasien' => ['view'],
            'kasir' => ['*'],
            'tagihan' => ['view', 'create', 'update', 'batal', 'gabung', 'split', 'subsidi'],
            'pendaftaran' => ['view'],
            'laporan' => ['view', 'kas_harian'],
            'sep' => ['view', 'terbit', 'update'],
            'billing' => ['*'],
        ],

        'Keuangan' => [
            'kasir' => ['*'],
            'tagihan' => ['*'],
            'berkas_klaim' => ['*'],
            'inacbg' => ['view', 'grouping', 'hasil_grouping', 'katalog'],
            'bridging_bpjs' => ['peserta_view', 'sep', 'monitoring'],
            'laporan' => ['view', 'pendapatan', 'kas_harian'],
            'billing' => ['view'],
            'sirs' => ['*'],
        ],

        'Gudang' => [
            'gudang' => ['*'],
            'inventory' => ['*'],
            'master_data' => ['view', 'barang'],
            'laporan' => ['view', 'stok'],
            'depo' => ['view'],
            'cssd' => ['view', 'kelola'],
            'laundry' => ['view', 'kelola'],
            'ambulance' => ['view', 'kelola'],
        ],

        'Gudang_utama' => [
            'gudang' => ['*'],
            'inventory' => ['*'],
            'master_data' => ['view', 'barang'],
            'laporan' => ['view', 'stok'],
        ],

        'Administrasi_sdm' => [
            'sdm' => ['*'],
            'pasien' => ['view'],
            'laporan' => ['view'],
        ],

        'Administrasi_master_data' => [
            'master_data' => ['*'],
            'gudang' => ['view', 'barang', 'kategori', 'satuan'],
            'laporan' => ['view'],
        ],

        'Manajemen' => [
            'pasien' => ['view'],
            'pendaftaran' => ['view'],
            'pelayanan' => ['view', 'kunjungan_final', 'kunjungan_batal_final'],
            'kasir' => ['view'],
            'tagihan' => ['view'],
            'laporan' => ['*'],
            'berkas_klaim' => ['view'],
            'inacbg' => ['view', 'hasil_grouping'],
            'bridging_bpjs' => ['peserta_view'],
            'rawat_inap' => ['view'],
            'sirs' => ['view'],
            'billing' => ['view'],
            'surveilans' => ['view', 'alert'],
            'spm' => ['*'],
            'pis_pk' => ['view', 'hitung'],
            'penelitian' => ['view'],
        ],

        'Bedah' => [
            'pasien' => ['view'],
            'bedah' => ['*'],
            'rawat_inap' => ['view', 'kamar'],
        ],

        'Anastesi' => [
            'pasien' => ['view'],
            'anastesi' => ['*'],
            'bedah' => ['view', 'pelaksana'],
        ],

        'Kamar' => [
            'pasien' => ['view'],
            'rawat_inap' => ['view', 'permintaan_tempat_tidur', 'pengkjian', 'mutasi', 'kamar'],
        ],

        'Bridging' => [
            'bridging_bpjs' => ['*'],
            'bridging_satusehat' => ['*'],
            'inacbg' => ['*'],
            'berkas_klaim' => ['*'],
            'lis' => ['*'],
        ],
    ];

    /**
     * Peran yang hanya dibuat bila modulnya aktif pada instalasi tersebut.
     *
     * Instalasi klinik pratam dan klinik utama tidak menjalankan rawat inap,
     * bedah, maupun anastesi sehingga peran-peran ini tidak perlu ada.
     *
     * @var array<string, list<string>>
     */
    public const PERAN_TERBATAS_MODUL = [
        'Bedah' => ['bedah'],
        'Anastesi' => ['anastesi'],
        'Kamar' => ['rawat_inap'],
    ];

    /**
     * Seluruh izin yang dikenal, urut.
     *
     * @return list<string>
     */
    public static function semuaIzin(): array
    {
        $bernama = [];

        foreach (self::DOMAIN as $domain => $aksiDomain) {
            foreach ($aksiDomain as $aksi) {
                $bernama[] = "$domain.$aksi";
            }
        }

        sort($bernama);

        return $bernama;
    }

    /**
     * Daftar peran yang boleh dibuat, menurut modul yang aktif.
     *
     * @param  list<string>  $modulAktif
     * @return array<string, array<int|string, list<string>>>
     */
    public static function daftarPeran(array $modulAktif): array
    {
        $daftar = [];

        foreach (self::PERAN as $namaPeran => $domainPeran) {
            $butuhModul = self::PERAN_TERBATAS_MODUL[$namaPeran] ?? null;

            if ($butuhModul !== null) {
                $tersedia = true;

                foreach ($butuhModul as $modul) {
                    if (! in_array($modul, $modulAktif, true)) {
                        $tersedia = false;
                        break;
                    }
                }

                if (! $tersedia) {
                    continue;
                }
            }

            $daftar[$namaPeran] = $domainPeran;
        }

        return $daftar;
    }

    /**
     * Izin akhir untuk satu peran.
     *
     * `@param array<int|string, list<string>> $domainPeran`
     */
    public static function izinUntukPeran(array $domainPeran): array
    {
        $seluruhDomain = self::seluruhDomainDiminta($domainPeran);

        if ($seluruhDomain) {
            return self::semuaIzin();
        }

        $izin = [];

        foreach ($domainPeran as $domain => $aksi) {
            $semuaAksiDomain = self::DOMAIN[$domain] ?? [];

            foreach ($aksi as $aksiSingle) {
                if ($aksiSingle !== '*') {
                    $izin[] = "$domain.$aksiSingle";

                    continue;
                }

                foreach ($semuaAksiDomain as $aksiLengkap) {
                    $izin[] = "$domain.$aksiLengkap";
                }
            }
        }

        return array_values(array_unique($izin));
    }

    /**
     * Apakah peran meminta seluruh domain?
     *
     * @param  array<int|string, list<string>>  $domainPeran
     */
    private static function seluruhDomainDiminta(array $domainPeran): bool
    {
        return array_is_list($domainPeran) && in_array('*', $domainPeran, true);
    }
}
