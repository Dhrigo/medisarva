<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Asal Resep yang Diakui
    |--------------------------------------------------------------------------
    |
    | Daftar kode asal resep yang sah pada instalasi ini. Resep dengan asal di luar daftar ini akan memblokir episode saat verifikasi karena
    | aturan asal resep tidak dapat dilewati.
    |
    | Nilai bawaan mengikuti kebiasaan: P (dokter), I (UGD/IGD), dan AP1
    | (antrean pasien). Sesuaikan dengan FORMULIRUM lokal.
    |
    */

    'asal_resep_sah' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('APOTEK_ASAL_RESEP_SAH', 'P,I,AP1')),
    ))),

];
