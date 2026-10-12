<?php

namespace App\Enums;

/**
 * Jenis surat medis (MDI: satu tabel untuk semua surat).
 *
 * SIMGOS memakai tabel terpisah per surat; Apps Klinik menyatukannya agar
 * struktur baru tanpa berpindah tabel dan kontroler.
 */
enum JenisSurat: string
{
    case SAKIT = 'sakit';

    case SEHAT = 'sehat';

    case KELAHIRAN = 'kelahiran';

    case OPNAME = 'opname';

    /** Lembar transfer pasien ke fasilitas lain. */
    case TRANSFER = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::SAKIT => 'Surat Keterangan Sakit',
            self::SEHAT => 'Surat Keterangan Sehat',
            self::KELAHIRAN => 'Surat Keterangan Kelahiran',
            self::OPNAME => 'Surat Keterangan Opname',
            self::TRANSFER => 'Lembar Transfer Pasien',
        };
    }

    /**
     * Kolom detail yang wajib ada per jenis.
     *
     * @return list<string>
     */
    public function detailWajib(): array
    {
        return match ($this) {
            self::SAKIT => ['mulai', 'jumlah_hari', 'diagnosis'],
            self::SEHAT => ['kesimpulan'],
            self::KELAHIRAN => ['tanggal_lahir', 'jenis_kelamin_bayi', 'induk'],
            self::OPNAME => ['kesimpulan'],
            self::TRANSFER => ['tujuan', 'diagnosis', 'kondisi_pindah'],
        };
    }
}
