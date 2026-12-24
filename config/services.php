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

    'subscription' => [
        'price' => env('SUBSCRIPTION_PRICE', 20000),
        'bank_account' => env('SUBSCRIPTION_BANK_ACCOUNT', 'BCA 5060354202 a.n. RICHO ANDIKA PUTRA'),
        'qris_merchant' => env('SUBSCRIPTION_QRIS_MERCHANT', 'VELNUTRI SUBSCRIPTION'),
    ],

    'midtrans_sandbox' => [
    'enabled' => env('MIDTRANS_SANDBOX_ENABLED', false),
    'server_key' => env('MIDTRANS_SANDBOX_SERVER_KEY'),
    'signature_secret_key' => env(
        'MIDTRANS_SANDBOX_SIGNATURE_SECRET_KEY'
    ),
],

];
