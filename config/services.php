<?php

return [
    'firebase' => [
        'project_id' => env('FIREBASE_PROJECT_ID', 'hidaya-libya'),
        'credentials' => storage_path('firebase.json'),
    ],

    'apns' => [
        'key_id' => env('APNS_KEY_ID', 'SF9J45W55J'),
        'team_id' => env('APNS_TEAM_ID', 'K3R975VS5B'),
        'bundle_id' => env('APNS_BUNDLE_ID', 'com.hidaya.iosapp.libya2'),
        'private_key_path' => env('APNS_PRIVATE_KEY_PATH', public_path('AuthKey_SF9J45W55J.p8')),
        'production' => env('APNS_PRODUCTION', env('APP_ENV') !== 'local'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Stripe, Mailgun, SparkPost and others. This file provides a sane
    | default location for this type of information, allowing packages
    | to have a conventional place to find your various credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
    ],

    'ses' => [
        'key' => env('SES_KEY'),
        'secret' => env('SES_SECRET'),
        'region' => env('SES_REGION', 'us-east-2'),
    ],

    'sparkpost' => [
        'secret' => env('SPARKPOST_SECRET'),
    ],

    'stripe' => [
        'model' => App\User::class,
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
    ],

];
