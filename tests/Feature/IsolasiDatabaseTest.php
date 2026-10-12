<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Penjaga agar test tidak pernah menghapus database pengembangan.
 *
 * `RefreshDatabase` menghapus lalu membangun ulang skema. Bila test berjalan
 * memakai koneksi default `.env` (`apps_klinik`), seluruh data klinis
 * pengembangan hilang. phpunit.xml menunjuk `apps_klinik_test`, dan test ini
 * memastikan pemisahan itu tetap berlaku.
 */
final class IsolasiDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_test_bukan_database_pengembangan(): void
    {
        $nama = (string) config('database.connections.'.config('database.default').'.database');

        $this->assertNotSame(
            'apps_klinik',
            $nama,
            'Test berjalan memakai database pengembangan apps_klinik. Periksa DB_DATABASE di phpunit.xml.'
        );

        $this->assertStringEndsWith(
            '_test',
            $nama,
            "Database test '{$nama}' tidak berakhiran _test."
        );
    }

    public function test_migrasi_domain_laboratorium_tersedia_di_database_test(): void
    {
        $this->assertTrue(
            Schema::hasTable('lab_orders'),
            'Migrasi domain laboratorium belum berjalan pada database test.'
        );

        $this->assertTrue(Schema::hasTable('lab_hasils'));
        $this->assertTrue(Schema::hasTable('lab_parameters'));
    }
}
