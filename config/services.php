<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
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
    | Telegram Inventory
    |--------------------------------------------------------------------------
    */

    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'group_chat_id' => env('TELEGRAM_GROUP_CHAT_ID'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Telegram Stock Notification
    |--------------------------------------------------------------------------
    */

    'telegram_stock' => [
        'token' => env('TELEGRAM_STOCK_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_STOCK_CHAT_ID'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Telegram Login OTP
    |--------------------------------------------------------------------------
    */

    'telegram_otp' => [
        'token' => env('TELEGRAM_OTP_BOT_TOKEN'),
    ],

];
