<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Lisensi aplikasi
    |--------------------------------------------------------------------------
    |
    | bypass=true mematikan gerbang lisensi (status selalu aktif) untuk tahap
    | pembangunan/uji tanpa lisensi terdaftar. Untuk produksi, biarkan kosong
    | atau false. Tetap terbaca oleh `LicenseService::checkLicense()`.
    |
    */
    'bypass' => env('LICENSE_BYPASS', false),
];
