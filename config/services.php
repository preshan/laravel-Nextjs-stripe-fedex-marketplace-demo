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

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'restricted_key' => env('STRIPE_RESTRICTED_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'fedex' => [
        'client_id' => env('FEDEX_CLIENT_ID'),
        'client_secret' => env('FEDEX_CLIENT_SECRET'),
        'account_number' => env('FEDEX_ACCOUNT_NUMBER'),
        'base_url' => env('FEDEX_BASE_URL', 'https://apis-sandbox.fedex.com'),
        'token_url' => env('FEDEX_TOKEN_URL', 'https://apis-sandbox.fedex.com/oauth/token'),
        'origin_name' => env('FEDEX_ORIGIN_NAME', 'Demo Warehouse'),
        'origin_phone' => env('FEDEX_ORIGIN_PHONE', '2125550100'),
        'origin_line1' => env('FEDEX_ORIGIN_LINE1', '350 5th Ave'),
        'origin_city' => env('FEDEX_ORIGIN_CITY', 'New York'),
        'origin_state' => env('FEDEX_ORIGIN_STATE', 'NY'),
        'origin_postal_code' => env('FEDEX_ORIGIN_POSTAL_CODE', '10001'),
        'origin_country' => env('FEDEX_ORIGIN_COUNTRY', 'US'),
        'packaging_type' => env('FEDEX_PACKAGING_TYPE', 'YOUR_PACKAGING'),
        'label_image_type' => env('FEDEX_LABEL_IMAGE_TYPE', 'PDF'),
        'label_stock_type' => env('FEDEX_LABEL_STOCK_TYPE', 'PAPER_4X6'),
    ],

    'settlement' => [
        'currency' => env('SETTLEMENT_CURRENCY', 'USD'),
    ],

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@marketplace.demo'),
        'password' => env('ADMIN_PASSWORD', 'password'),
        'token' => env('ADMIN_TOKEN', 'demo-admin-token'),
    ],

];
