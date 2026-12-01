<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Geocoding (verifikasi alamat checkout)
    |--------------------------------------------------------------------------
    |
    | Dipakai server untuk memverifikasi titik alamat saat checkout: alamat
    | jalan di-geocode lewat Photon, lalu dibandingkan dengan titik yang
    | dikirim client; bila tidak ketemu, titik client di-reverse-geocode
    | lewat Nominatim dan dicocokkan dengan teks alamat. max_mismatch_km
    | adalah selisih maksimal yang masih dianggap cocok antara titik
    | client dan hasil geocode.
    |
    */

    'geocoding' => [
        'photon_url' => env('PHOTON_URL', 'https://photon.komoot.io/api/'),
        'nominatim_url' => env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org'),
        'timeout' => env('GEOCODING_TIMEOUT', 5),
        'max_mismatch_km' => env('GEOCODING_MAX_MISMATCH_KM', 3),
    ],

];
