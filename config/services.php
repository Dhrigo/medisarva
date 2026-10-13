<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Bridging fasyankes (Satu Sehat, Kemenkes, BPJS VClaim, iDRG)
    |--------------------------------------------------------------------------
    |
    | Nilai yang terjanyi diisi dari .env ketika kredensial produksi datang
    | dari penyelenggaranya. Antrean dan transport sudah siap; driver hanya
    | menanti nilai di sini (lihat perintah `bridging:cek-siaga`).
    |
    */

    'satu_sehat' => [
        'url' => env('SATU_SEHAT_URL'),
        'auth_url' => env('SATU_SEHAT_AUTH_URL'),
        'client_id' => env('SATU_SEHAT_CLIENT_ID'),
        'client_secret' => env('SATU_SEHAT_CLIENT_SECRET'),
        'timeout' => env('SATU_SEHAT_TIMEOUT', 30),
        'org_id' => env('SATU_SEHAT_ORG_ID'),

        // Sandbox Satu Sehat: validator menolak identifier pasien-fasilitas
        // ("Invalid identifiers"). Untuk uji sandbox, aktifkan saklar ini agar
        // POST Patient hanya membawa NIK. Produksi tetap membawa keduanya.
        'tanpa_rm' => env('SATU_SEHAT_TANPA_RM', false),
    ],

    // Limang sub-layanan Kemenkes kini berada di satu portal RS Online
    // (sirs.kemkes.go.id). Masing-masing mengamanatkan dua bentuk kredensial:
    //   skema=xid    → pasangan X-Id + X-Key (pola lama SIMGOS)
    //   skema=basic  → KEMKES_*_USER + KEMKES_*_PASS (HTTP Basic Apigility)
    //   skema=bearer → KEMKES_*_TOKEN
    'kemkes' => [
        'timeout' => env('KEMKES_TIMEOUT', 30),
        'sirs' => env('KEMKES_SIRS_URL') ? [
            'url' => env('KEMKES_SIRS_URL'),
            'skema' => env('KEMKES_SIRS_SKEMA', 'xid'),
            'id' => env('KEMKES_SIRS_ID'),
            'key' => env('KEMKES_SIRS_KEY'),
            'user' => env('KEMKES_SIRS_USER'),
            'pass' => env('KEMKES_SIRS_PASS'),
            'token' => env('KEMKES_SIRS_TOKEN'),
        ] : null,
        'siranap' => env('KEMKES_SIRANAP_URL') ? [
            'url' => env('KEMKES_SIRANAP_URL'),
            'skema' => env('KEMKES_SIRANAP_SKEMA', 'xid'),
            'id' => env('KEMKES_SIRANAP_ID'),
            'key' => env('KEMKES_SIRANAP_KEY'),
            'user' => env('KEMKES_SIRANAP_USER'),
            'pass' => env('KEMKES_SIRANAP_PASS'),
            'token' => env('KEMKES_SIRANAP_TOKEN'),
        ] : null,
        'sitb' => env('KEMKES_SITB_URL') ? [
            'url' => env('KEMKES_SITB_URL'),
            'skema' => env('KEMKES_SITB_SKEMA', 'xid'),
            'id' => env('KEMKES_SITB_ID'),
            'key' => env('KEMKES_SITB_KEY'),
            'user' => env('KEMKES_SITB_USER'),
            'pass' => env('KEMKES_SITB_PASS'),
            'token' => env('KEMKES_SITB_TOKEN'),
        ] : null,
        'sisrute' => env('KEMKES_SISRUTE_URL') ? [
            'url' => env('KEMKES_SISRUTE_URL'),
            'skema' => env('KEMKES_SISRUTE_SKEMA', 'xid'),
            'id' => env('KEMKES_SISRUTE_ID'),
            'key' => env('KEMKES_SISRUTE_KEY'),
            'user' => env('KEMKES_SISRUTE_USER'),
            'pass' => env('KEMKES_SISRUTE_PASS'),
            'token' => env('KEMKES_SISRUTE_TOKEN'),
        ] : null,
        'rsonline' => env('KEMKES_RSONLINE_URL') ? [
            'url' => env('KEMKES_RSONLINE_URL'),
            'skema' => env('KEMKES_RSONLINE_SKEMA', 'xid'),
            'id' => env('KEMKES_RSONLINE_ID'),
            'key' => env('KEMKES_RSONLINE_KEY'),
            'user' => env('KEMKES_RSONLINE_USER'),
            'pass' => env('KEMKES_RSONLINE_PASS'),
            'token' => env('KEMKES_RSONLINE_TOKEN'),
        ] : null,
    ],

    'bpjs' => [
        'url' => env('BPJS_VCLAIM_URL'),
        'id' => env('BPJS_CONSID'),
        'key' => env('BPJS_SECRET'),
        'user_key' => env('BPJS_USER_KEY'),
    ],

    'inacbg' => [
        'url' => env('INACBG_URL'),
        'kunci_hex' => env('INACBG_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
