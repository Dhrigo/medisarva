<?php

namespace App\Console\Commands;

use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

/**
 * Menyambungkan akun administrator bootstrap ke rantai posker.
 *
 * Aplikasi tidak memiliki superuser implisit. Akun bootstrap tetap necesita
 * akses penuh, namun akses itu harus berasal dari Posker dan Role seperti
 * pengguna lain agar dapat diaudit dan dicabut.
 *
 * Perintah ini aman dijalankan berulang kali.
 */
class SinkronAdminPosker extends Command
{
    protected $signature = 'posker:sinkron-admin
        {--username= : Username akun bootstrap, default dari config auth.bootstrap_admin}
        {--posker=Administrator : Nama posker yang akan dibuat bila belum ada}
        {--detach : Lepaskan tautan posker dari akun bootstrap}';

    protected $description = 'Hubungkan akun administrator bootstrap ke Posker Administrator';

    public function handle(): int
    {
        $username = (string) ($this->option('username') ?: config('auth.bootstrap_admin.username'));

        $user = User::where('username', $username)->first();

        if ($user === null) {
            $this->error("Pengguna '{$username}' tidak ditemukan.");

            return self::FAILURE;
        }

        if ($this->option('detach')) {
            return $this->lepas($user);
        }

        $role = Role::where('name', 'Admin')->first();

        if ($role === null) {
            $this->error('Role Admin belum ada. Jalankan `php artisan db:seed --class=RoleSeeder` lebih dulu.');

            return self::FAILURE;
        }

        $posker = Posker::firstOrCreate(['nama' => (string) $this->option('posker')]);

        if (! $posker->roles()->where('roles.id', $role->id)->exists()) {
            $posker->roles()->syncWithoutDetaching([$role->id]);
            $this->line("Posker '{$posker->nama}' ditautkan ke role Admin.");
        }

        $staff = Staff::where('users', $user->id)->first();

        if ($staff === null) {
            $staff = new Staff;
            $staff->users = $user->id;
            $staff->nama = $user->name;
            $staff->nik = (string) $user->id;
            $staff->npwp = '-';
            $staff->tgl_masuk = now()->toDateString();
            $staff->kewarganegaraan = 'WNI';
        }

        $staff->status_pegawaian = $posker->id;
        $staff->save();

        $this->info("Pengguna '{$user->username}' kini memakai posker '{$posker->nama}'.");
        $this->line('Izin dihitung dari rantai posker, bukan superuser implisit.');

        return self::SUCCESS;
    }

    private function lepas(User $user): int
    {
        $staff = Staff::where('users', $user->id)->first();

        if ($staff === null) {
            $this->warn('Pengguna tidak memiliki record Staff.');

            return self::SUCCESS;
        }

        $staff->status_pegawaian = null;
        $staff->save();

        $this->info("Tautan posker untuk '{$user->username}' dilepas. Pengguna kini tidak memiliki izin.");

        return self::SUCCESS;
    }
}
