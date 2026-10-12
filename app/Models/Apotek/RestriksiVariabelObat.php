<?php

namespace App\Models\Apotek;

use Illuminate\Database\Eloquent\Model;

/**
 * Aturan variabel untuk satu barang: formularium, diagnosis, dan DPJP.
 *
 * Kolom yang null berarti tidak ada syarat pada aspek itu. Seluruh syarat yang
 * terisi harus dipenuhi sekaligus.
 */
class RestriksiVariabelObat extends Model
{
    protected $table = 'apotek_restriksi_variabel';

    protected $fillable = [
        'kode_barang',
        'formularium',
        'diagnosis',
        'dpjp',
        'catatan',
        'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'formularium' => 'integer',
            'diagnosis' => 'array',
            'dpjp' => 'array',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Bentuk aturan yang siap dibaca GerbangKeselamatan.
     *
     * @return array{formularium?: int, diagnosis?: list<string>, dpjp?: list<string>}
     */
    public function sebagaiSyarat(): array
    {
        $syarat = [];

        if ($this->formularium !== null) {
            $syarat['formularium'] = $this->formularium;
        }

        if ($this->diagnosis !== null && $this->diagnosis !== []) {
            $syarat['diagnosis'] = array_values($this->diagnosis);
        }

        if ($this->dpjp !== null && $this->dpjp !== []) {
            $syarat['dpjp'] = array_values($this->dpjp);
        }

        return $syarat;
    }
}
