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

    // Fardar Express parcel booking. Each tenant's client ID and API key are kept on its
    // FARDAR tenant integration, not here.
    'fardar' => [
        'order_url' => env('FARDAR_ORDER_URL', 'https://www.fdedomestic.com/api/parcel/new_api_v1.php'),
        'timeout' => (int)env('FARDAR_TIMEOUT', 20),
    ],

    // WhatsApp Cloud API (Meta Graph API). Each tenant's access token, app secret and phone
    // number ID are kept on its WHATSAPP_CLOUD tenant integration, not here.
    'whatsapp' => [
        'graph_url' => env('WHATSAPP_GRAPH_URL', 'https://graph.facebook.com'),
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v23.0'),
        'timeout' => (int)env('WHATSAPP_TIMEOUT', 20),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
