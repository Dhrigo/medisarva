<?php

namespace Database\Seeders;

use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Dokter;
use App\Models\Module\SDM\Staff;
use App\Models\perawat;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Akun uji khusus lingkungan non-produksi.
 *
 * Kop Vulnerability Governance: password seragam hanya aman untuk demo dev,
 * seeder ini menolak jalan pada produksi agar tidak mengundang akun lemah.
 */
class AkunUjiSeeder extends Seeder
{
    /**
     * Daftar akun: username, nama, peran, jenis pegawai pendukung (staff/dokter/perawat).
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private const AKUN = [
        ['admin', 'Administrator Medisarva', 'Admin', 'staff'],
        ['kasir', 'Staf Kasir Medisarva', 'Kasir', 'staff'],
        ['pendaftaran', 'Staf Pendaftaran Medisarva', 'Pendaftaran', 'staff'],
        ['keuangan', 'Staf Keuangan Medisarva', 'Keuangan', 'staff'],
        ['apoteker', 'Apoteker Medisarva', 'Apoteker', 'staff'],
        ['lab', 'Analis Laboratorium Medisarva', 'Lab', 'staff'],
        ['dokter', 'Dokter Umum Medisarva', 'Dokter', 'dokter'],
        ['perawat', 'Perawat Medisarva', 'Perawat', 'perawat'],
        ['bidan', 'Bidan Medisarva', 'Bidan', 'perawat'],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('AkunUjiSeeder dilewati: hanya untuk non-produksi.');

            return;
        }

        foreach (self::AKUN as [$username, $nama, $namaPeran, $jenisPegawai]) {
            $user = User::firstOrCreate(
                ['username' => $username],
                [
                    'name' => $nama,
                    'email' => "$username@medisarva.dev",
                    'password' => 'medisarva123',
                ],
            );

            $peran = Role::where('name', $namaPeran)->first();
            if ($peran === null) {
                $this->command?->warn("Peran $namaPeran belum ada — lewati akun $username.");

                continue;
            }

            $posker = Posker::firstOrCreate(['nama' => "Posker Uji $namaPeran"]);
            $posker->roles()->sync([$peran->id]);

            $pegawai = match ($jenisPegawai) {
                'dokter' => Dokter::updateOrCreate(
                    ['users' => $user->id],
                    [
                        'nama' => $nama,
                        'nik' => 'D'.$username,
                        'npwp' => 'N'.$username,
                        'kode' => 'D-'.$username,
                        'poli' => 'Umum',
                        'tgl_masuk' => now()->toDateString(),
                        'kewarganegaraan' => 'Indonesia',
                        'status_pegawaian' => $posker->id,
                    ],
                ),
                'perawat' => perawat::updateOrCreate(
                    ['users' => $user->id],
                    [
                        'nama' => $nama,
                        'nik' => 'P'.$username,
                        'npwp' => 'N'.$username,
                        'tgl_masuk' => now()->toDateString(),
                        'kewarganegaraan' => 'Indonesia',
                        'status_pegawaian' => $posker->id,
                    ],
                ),
                default => Staff::updateOrCreate(
                    ['users' => $user->id],
                    [
                        'nama' => $nama,
                        'nik' => 'S'.$username,
                        'npwp' => 'N'.$username,
                        'tgl_masuk' => now()->toDateString(),
                        'kewarganegaraan' => 'Indonesia',
                        'status_pegawaian' => $posker->id,
                    ],
                ),
            };

            $this->command?->line("akun $username ({$user->id}) -> peran $namaPeran (pegawai {$pegawai->id})");
        }
    }
}
