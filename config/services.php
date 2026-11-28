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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Visit Light
    |--------------------------------------------------------------------------
    |
    | Login memakai API user yang sama dengan modul AO. Customer juga diambil
    | dari Customer API yang sama, sehingga tidak perlu duplikasi data master.
    |
    */

    'user_api' => [
        'url' => env('USER_API_URL'),
        'key' => env('AGENDA_TOKEN'),
        'timeout' => (int) env('USER_API_TIMEOUT', 5),
        'connect_timeout' => (int) env('USER_API_CONNECT_TIMEOUT', 3),
        'cache_ttl' => (int) env('USER_API_CACHE_TTL', 30),
    ],

    'customer_api' => [
        'base_url' => env('CUSTOMER_API_BASE_URL', 'https://lssoft88.xyz/api'),
        'key' => env('CUSTOMER_API_PASSWORD'),
    ],

    'module_sso' => [
        // Harus sama persis dengan MODULE_SSO_KEY di .env portal ppi-dist.
        'key' => env('MODULE_SSO_KEY', ''),
        'previous_key' => env('MODULE_SSO_PREVIOUS_KEY', ''),
        'leeway' => (int) env('MODULE_SSO_LEEWAY', 60),
        'module' => env('MODULE_SSO_CODE', 'VST'),
    ],

    'bypass_login' => [
        // Kunci khusus URL shortcut owner/manajer (terpisah dari MODULE_SSO_KEY).
        'key' => env('BYPASS_LOGIN_KEY', ''),
        // Daftar username yang boleh memakai bypass, pisahkan dengan koma.
        'users' => env('BYPASS_LOGIN_USERS', ''),
    ],

    'visit_light' => [
        // URL publik folder public Visit Light, dipakai AO untuk membuka foto.
        'public_url' => env('VISIT_LIGHT_URL', 'http://localhost/visit_sales/public'),
    ],

];
