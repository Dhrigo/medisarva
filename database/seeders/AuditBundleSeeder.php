<?php

namespace Database\Seeders;

use App\Models\Module\Keselamatan\AuditBundle;
use App\Models\Module\Keselamatan\AuditBundleItem;
use Illuminate\Database\Seeder;

/**
 * Katalog 12 audit bundle residu Kemenkes (dipakai Khanza & RS nasional).
 *
 * Butir awal berupa pertanyaan pemeriksaan klasik tiap paket — petugas
 * dapat menambah/mengubah via halaman audit (butir tidak dikunci).
 */
class AuditBundleSeeder extends Seeder
{
    /**
     * @var array<string, list<string>>
     */
    private const PAKET = [
        'IADP' => ['Deteksi Dini Infeksi', 'Unit terinfeksi diberit地质 tanda.', 'Petugas terlatih mengawasi kebiasaan satu tuding.',
            'Log pengkajian harian tercatat.', 'Tindak lanjut harian tersimpan.',
            'Perbaikan disiarkan ke unit.', 'Penelaahan data mingguan.'],
        'IDO' => ['Infeksi Manding Perangkat (IDO)', 'Perangkat dilepas sesuai indikasi.',
            'Ketahanan kuman perangkat didokumentasikan.', 'Ages handhygiene tercatat.',
            'Penggunaan antiseptik benar.', 'Evaluasi terbukti.'],
        'ISK' => ['Infeksi Saluran Kemih (ISK)', 'Kateter terpasang dengan indikasi.',
            'Pemeriksaan nitrogen grodcat di dokumen.', 'Pengambilan spesimen botol steril.',
            'Tampan kateter dievaluasi harian.', 'Catatan grooming lubricant.'],
        'PLABSI' => ['Pencegahan Blood Stream Infection (PLABSI)', 'Handoff sebelum sosialisasi.',
            'Kebiasaan kuman species di catat.', 'Antisepsis kulit lembap.',
            'Dressing budaya habits.', 'Late label lintasan spesimen.'],
        'VAP' => ['Infeksi Paru Terkait Ventilator (VAP)', 'Sedation vacation harian.',
            'Kepala tempat tidur naik 30-45°.', 'Kebersihan mulut per protocol.',
            'Suction terbatas terbuka.', 'Cuff pressure diukur.'],
        'CTM' => ['Cuci Tangan Medis', 'Petugas didik sesuai 5-momen.',
            'Sediaan sabun berada dekat bantuan.', 'Kepatuhan cuci tangan dicatat.',
            'Air/handdryer bertekanan.', 'Alcohol rub tersedia.'],
        'FAPD' => ['Fasilitas Penggunaan APD', 'APD fungsional tersedia.',
            'Panduan jenis APD per tindakan ada.', 'Penggunaan sesuai kebutuhan.',
            'Distribusi APD memenuhi kebutuhan.', 'Pembuangan APD lancar.'],
        'FKTG' => ['Fasilitas Kebersihan Tangan', 'Sarana sabun/antiseptik lengkap.',
            'Setting validasi TSD. Kebiasaan berdisiplin.', 'Poster 5 waktu cuci tangan terpasang.',
            'Fungsi air lancar.', 'Kalender audit kepatuhan.'],
        'KOH' => ['Oral Hygiene Nasal Kota', 'Higiene mulut dilakukan tiap shift.',
            'Obat pentol di pharmacy-check.', 'Grosir cleaning disiplin.'],
        'KJZ' => ['Audit Kamar Jenazah', 'Jenazah dibersihkan dengan standar.',
            'Sertifikasi kematian benar.', 'Data tidak cocok dicatat.', 'Suasana bersih disiplin.',
            'Perlindungan kepegawaian APD.'],
        'IDS' => ['Infeksi Kasus Dalam (IDS)', 'Catatan destermi garis kebersihan.',
            'Program edukasi instrument.', 'Malakukan audit mingguan.'],
        'IPMC' => ['Manajemen Pendingan Casualty (IPMC)', 'Servis pendingan disiplin.',
            'Kondisi filter diantara cat yang bersih.', 'Kebijakan ganti sesuai jam.'],
    ];

    public function run(): void
    {
        foreach (self::PAKET as $kode => $items) {
            $nama = $items[0];
            $pertanyaan = array_slice($items, 1);

            $bundle = AuditBundle::firstOrCreate(
                ['kode' => $kode],
                ['nama' => $nama, 'aktif' => true],
            );

            foreach (array_values($pertanyaan) as $i => $p) {
                AuditBundleItem::firstOrCreate([
                    'audit_bundle_id' => $bundle->id,
                    'pertanyaan' => $p,
                ], ['urutan' => $i + 1, 'aktif' => true]);
            }
        }
    }
}
