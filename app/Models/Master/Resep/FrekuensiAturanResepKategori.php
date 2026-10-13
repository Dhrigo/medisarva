<?php

namespace App\Models\Master\Resep;

use Illuminate\Database\Eloquent\Model;

/**
 * Kategori aturan frekuensi resep (Harian, Sepekan, Intermiten, Kondisional).
 *
 * Dilakukan terpisah agar pengelompokan aturan frekuensi dapat dikelola
 * sendiri tanpa mengubah baris aturan frekuensi.
 */
class FrekuensiAturanResepKategori extends Model
{
    protected $table = 'master_frekuensi_aturan_reseps_kategoris';

    protected $fillable = ['nama'];
}
