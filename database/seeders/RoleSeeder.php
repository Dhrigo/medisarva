<?php

namespace Database\Seeders;

use App\Models\Settings\Setting_Fasilitas;
use App\Support\PeranIzin;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $guard = config('auth.defaults.guard', 'web');

        $permissions = PeranIzin::semuaIzin();

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => $guard,
            ]);
        }

        $daftarPeran = PeranIzin::daftarPeran($this->modulAktif());

        foreach ($daftarPeran as $namaPeran => $domainPeran) {
            $role = Role::firstOrCreate([
                'name' => $namaPeran,
                'guard_name' => $guard,
            ]);

            $role->syncPermissions(PeranIzin::izinUntukPeran($domainPeran));
        }
    }

    /**
     * @return list<string>
     */
    private function modulAktif(): array
    {
        $fasilitas = Setting_Fasilitas::aktif();

        if ($fasilitas === null) {
            return [];
        }

        return $fasilitas->modulAktif()->all();
    }
}
