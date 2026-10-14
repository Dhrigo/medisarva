<?php

namespace App\Enums;

/**
 * Modul klinik yang dapat diaktifkan per jenis fasilitas.
 *
 * Nilai enum ini adalah kunci yang dipakai pada tabel `modul`. Daftar modul
 * dipisah dari daftar peran agar penambahan modul tidak mewajibkan perubahan
 * kode.
 */
enum ModulKlinik: string
{
    case PENDAFTARAN = 'pendaftaran';
    case PELAYANAN = 'pelayanan';
    case LABORATORIUM = 'laboratorium';
    case RADIOLOGI = 'radiologi';
    case APOTEK = 'apotek';
    case STOK_APOTEK = 'stok_apotek';
    case KASIR = 'kasir';
    case GUDANG = 'gudang';
    case INVENTARIS = 'inventaris';
    case SDM = 'sdm';
    case MASTER_DATA_MEDIS = 'master_data_medis';
    case LAPORAN = 'laporan';
    case BRIDGING_BPJS = 'bridging_bpjs';
    case BRIDGING_SATUSEHAT = 'bridging_satusehat';
    case INA_CBG = 'ina_cbg';
    case BERKAS_KLAIM = 'berkas_klaim';
    case INTEGRASI_LIS = 'integrasi_lis';
    case RAWAT_INAP = 'rawat_inap';
    case BEDAH = 'bedah';
    case ANASTESI = 'anastesi';
    case OBSTETRI = 'obstetri';
    case KIPI = 'kipi';
    case ASUHAN_KEPERAWATAN = 'asuhan_keperawatan';
    case PERSETUJUAN_TINDAKAN = 'persetujuan_tindakan';
    case BRIDGING_INTERNAL = 'bridging_internal';
    case SEP = 'sep';
    case VISITE = 'visite';
    case DEPO_FARMASI = 'depo_farmasi';
    case LAYANAN_KHUSUS = 'layanan_khusus';
    case CSSD = 'cssd';
    case BANK_DARAH = 'bank_darah';
    case JENAZAH = 'jenazah';
    case AMBULANCE = 'ambulance';
    case LAUNDRY = 'laundry';
    case SIRS = 'sirs';
    case BILLING = 'billing';
    case KIA = 'kia';
    case KB = 'kb';
    case IMUNISASI = 'imunisasi';
    case GIZI = 'gizi';
    case KESLING = 'kesling';
    case SURVEILANS = 'surveilans';
    case SPM = 'spm';
    case PIS_PK = 'pis_pk';
    case RADIOTERAPI = 'radioterapi';
    case RESIDENSI = 'residensi';
    case FORENSIK = 'forensik';
    case TRANSPLANTASI = 'transplantasi';
    case PENELITIAN = 'penelitian';

    /**
     * Modul rawat inap hanya boleh aktif di rumah sakit.
     */
    public function requiresRumahSakit(): bool
    {
        return in_array($this, [
            self::RAWAT_INAP,
            self::BEDAH,
            self::ANASTESI,
            self::OBSTETRI,
            self::INA_CBG,
            self::BERKAS_KLAIM,
            self::SEP,
            self::VISITE,
            self::DEPO_FARMASI,
            self::LAYANAN_KHUSUS,
            self::CSSD,
            self::BANK_DARAH,
            self::JENAZAH,
            self::SIRS,
            self::BILLING,
            self::RADIOTERAPI,
            self::RESIDENSI,
            self::FORENSIK,
            self::TRANSPLANTASI,
            self::PENELITIAN,
        ], true);
    }

    /**
     * Modul penunjang khusus rumah sakit.
     */
    public function isRumahSakitOnly(): bool
    {
        return $this->requiresRumahSakit() || in_array($this, [
            self::ASUHAN_KEPERAWATAN,
            self::KIPI,
            self::PERSETUJUAN_TINDAKAN,
        ], true);
    }

    /**
     * Modul stok dan gudang belum relevan untuk klinik pratam.
     */
    public function isMinimal(): bool
    {
        return ! in_array($this, [
            self::GUDANG,
            self::INVENTARIS,
            self::STOK_APOTEK,
        ], true);
    }

    /**
     * @return array<string, string>
     */
    public function label(): string
    {
        return match ($this) {
            self::PENDAFTARAN => 'Pendaftaran',
            self::PELAYANAN => 'Pelayanan',
            self::LABORATORIUM => 'Laboratorium',
            self::RADIOLOGI => 'Radiologi',
            self::APOTEK => 'Apotek',
            self::STOK_APOTEK => 'Stok Apotek',
            self::KASIR => 'Kasir',
            self::GUDANG => 'Gudang',
            self::INVENTARIS => 'Inventaris',
            self::SDM => 'SDM',
            self::MASTER_DATA_MEDIS => 'Master Data Medis',
            self::LAPORAN => 'Laporan',
            self::BRIDGING_BPJS => 'Bridging BPJS',
            self::BRIDGING_SATUSEHAT => 'Bridging Satu Sehat',
            self::INA_CBG => 'INA-CBG',
            self::BERKAS_KLAIM => 'Berkas Klaim',
            self::INTEGRASI_LIS => 'Integrasi LIS',
            self::RAWAT_INAP => 'Rawat Inap',
            self::BEDAH => 'Bedah',
            self::ANASTESI => 'Anastesi',
            self::OBSTETRI => 'Obstetri',
            self::KIPI => 'KIPI',
            self::ASUHAN_KEPERAWATAN => 'Asuhan Keperawatan',
            self::PERSETUJUAN_TINDAKAN => 'Persetujuan Tindakan',
            self::BRIDGING_INTERNAL => 'Bridging Antar Instalasi',
            self::SEP => 'SEP BPJS',
            self::VISITE => 'Visite Dokter',
            self::DEPO_FARMASI => 'Depo Farmasi',
            self::LAYANAN_KHUSUS => 'Layanan Khusus (ICU/HD)',
            self::CSSD => 'CSSD',
            self::BANK_DARAH => 'Bank Darah',
            self::JENAZAH => 'Kamar Jenazah',
            self::AMBULANCE => 'Ambulance',
            self::LAUNDRY => 'Laundry',
            self::SIRS => 'Pelaporan SIRS',
            self::BILLING => 'Billing Rawat Inap',
            self::KIA => 'Kesehatan Ibu dan Anak',
            self::KB => 'Keluarga Berencana',
            self::IMUNISASI => 'Imunisasi',
            self::GIZI => 'Gizi Masyarakat',
            self::KESLING => 'Kesehatan Lingkungan',
            self::SURVEILANS => 'Surveilans Penyakit',
            self::SPM => 'Standar Pelayanan Minimal',
            self::PIS_PK => 'PIS-PK Keluarga Sehat',
            self::RADIOTERAPI => 'Radioterapi & Nuklir',
            self::RESIDENSI => 'Pendidikan Residen',
            self::FORENSIK => 'Forensik & Visum',
            self::TRANSPLANTASI => 'Transplantasi',
            self::PENELITIAN => 'Penelitian Klinis',
        };
    }

    /**
     * Modul yang otomatis aktif untuk semua jenis fasilitas.
     *
     * @return list<self>
     */
    public static function defaultAktif(): array
    {
        return [
            self::PENDAFTARAN,
            self::PELAYANAN,
            self::LABORATORIUM,
            self::RADIOLOGI,
            self::APOTEK,
            self::KASIR,
            self::SDM,
            self::MASTER_DATA_MEDIS,
            self::LAPORAN,
            self::BRIDGING_SATUSEHAT,
            self::BRIDGING_INTERNAL,
        ];
    }

    /**
     * Modul tambahan untuk klinik utama di atas modul minimal.
     *
     * @return list<self>
     */
    public static function tambahanUntuk(string $jenis): array
    {
        return match ($jenis) {
            JenisFasilitas::PRATAM->value => [self::STOK_APOTEK],
            JenisFasilitas::UTAMA->value => [self::STOK_APOTEK, self::BRIDGING_BPJS],
            JenisFasilitas::PUSKESMAS->value => [
                self::STOK_APOTEK, self::BRIDGING_BPJS,
                self::KIA, self::KB, self::IMUNISASI, self::GIZI,
                self::KESLING, self::SURVEILANS, self::SPM, self::PIS_PK,
            ],
            JenisFasilitas::MANDIRI->value => [],
            JenisFasilitas::RUMAH_SAKIT->value => [
                self::STOK_APOTEK, self::GUDANG, self::INVENTARIS,
                self::BRIDGING_BPJS, self::INA_CBG, self::BERKAS_KLAIM,
                self::INTEGRASI_LIS, self::RAWAT_INAP, self::BEDAH,
                self::ANASTESI, self::OBSTETRI, self::KIPI,
                self::ASUHAN_KEPERAWATAN, self::PERSETUJUAN_TINDAKAN,
                self::SEP, self::VISITE, self::DEPO_FARMASI,
                self::LAYANAN_KHUSUS, self::CSSD, self::BANK_DARAH,
                self::JENAZAH, self::AMBULANCE, self::LAUNDRY,
                self::SIRS, self::BILLING,
                self::KIA, self::KB, self::IMUNISASI, self::GIZI,
                self::KESLING, self::SURVEILANS, self::SPM, self::PIS_PK,
                self::RADIOTERAPI, self::RESIDENSI, self::FORENSIK,
                self::TRANSPLANTASI, self::PENELITIAN,
            ],
            default => [self::STOK_APOTEK],
        };
    }
}
