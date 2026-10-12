<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WebSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('set_bpjs')->insert([
            'CONSID' => '123456789',
            'USERNAME' => 'admin',
            'PASSWORD' => bcrypt('password123'),
            'SECRET_KEY' => 'your-secret-key',
            'USER_KEY' => 'your-user-key',
            'KPFK' => 'kpfk-value',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Seed kedua: Table kedua
        DB::table('set_sehats')->insert([
            'org_id' => 'ORG123',
            'client_id' => 'your-client-id',
            'client_secret' => 'your-client-secret',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Seed ketiga: Table ketiga
        DB::table('web_settings')->insert([
            'id' => 1,
            'nama' => 'Tekno App',
            'alamat' => 'Jl. Merdeka No. 123, Jakarta',
            'profile_image' => 'default.png',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
