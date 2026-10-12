<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pemasangan foreign key rawat inap pada instalasi yang tabelnya sudah ada
 * sebelum induksinya gagal karena nama constraint melebihi batas 64 karakter
 * MariaDB.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rawat_inap_kamars', function (Blueprint $t): void {
            if (! $this->eksis('rawat_inap_kamars', 'rinap_kamar_ruangan_fk')) {
                $t->foreign('rawat_inap_ruangan_id', 'rinap_kamar_ruangan_fk')
                    ->references('id')->on('rawat_inap_ruangans')->cascadeOnDelete();
            }
        });

        Schema::table('rawat_inap_tempat_tidurs', function (Blueprint $t): void {
            if (! $this->eksis('rawat_inap_tempat_tidurs', 'rinap_tidur_kamar_fk')) {
                $t->foreign('rawat_inap_kamar_id', 'rinap_tidur_kamar_fk')
                    ->references('id')->on('rawat_inap_kamars')->cascadeOnDelete();
            }
        });

        Schema::table('rawat_inap_rencanas', function (Blueprint $t): void {
            foreach ([
                ['pendaftaran_id', 'rinap_rencana_pendaftaran_fk', 'pendaftarans', true],
                ['pasien_id', 'rinap_rencana_pasien_fk', 'pasiens', false],
                ['dokter_id', 'rinap_rencana_dokter_fk', 'dokters', false],
            ] as [$kolom, $nama, $tabel, $cascade]) {
                if ($this->eksis('rawat_inap_rencanas', $nama)) {
                    continue;
                }

                $foreign = $t->foreign($kolom, $nama)->references('id')->on($tabel);

                if ($cascade) {
                    $foreign->cascadeOnDelete();
                } else {
                    $foreign->nullOnDelete();
                }
            }
        });

        Schema::table('rawat_inap_permintaan_tempat_tidurs', function (Blueprint $t): void {
            foreach ([
                ['rawat_inap_rencana_id', 'rinap_permintaan_rencana_fk', 'rawat_inap_rencanas'],
                ['pasien_id', 'rinap_permintaan_pasien_fk', 'pasiens'],
                ['tempat_tidur_id', 'rinap_permintaan_tidur_fk', 'rawat_inap_tempat_tidurs'],
            ] as [$kolom, $nama, $tabel]) {
                if ($this->eksis('rawat_inap_permintaan_tempat_tidurs', $nama)) {
                    continue;
                }

                $t->foreign($kolom, $nama)->references('id')->on($tabel)->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        foreach ([
            ['rawat_inap_permintaan_tempat_tidurs', ['rinap_permintaan_rencana_fk', 'rinap_permintaan_pasien_fk', 'rinap_permintaan_tidur_fk']],
            ['rawat_inap_rencanas', ['rinap_rencana_pendaftaran_fk', 'rinap_rencana_pasien_fk', 'rinap_rencana_dokter_fk']],
            ['rawat_inap_tempat_tidurs', ['rinap_tidur_kamar_fk']],
            ['rawat_inap_kamars', ['rinap_kamar_ruangan_fk']],
        ] as [$tabel, $daftar]) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            foreach ($daftar as $nama) {
                if ($this->eksis($tabel, $nama)) {
                    Schema::table($tabel, fn (Blueprint $t) => $t->dropForeign($nama));
                }
            }
        }
    }

    private function eksis(string $tabel, string $nama): bool
    {
        if (! Schema::hasTable($tabel)) {
            return false;
        }

        return (bool) DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('TABLE_SCHEMA', '=', DB::connection()->getDatabaseName())
            ->where('CONSTRAINT_NAME', '=', $nama)
            ->exists();
    }
};
