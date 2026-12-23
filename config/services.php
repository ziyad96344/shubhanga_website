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

    // Online payments. Leave the keys empty to offer cash on delivery only.
    'razorpay' => [
        'key' => env('RAZORPAY_KEY_ID'),
        'secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    // Courier partner (Shiprocket or Delhivery). Filled in from Admin > Settings > Courier partner.
    'courier' => [
        'provider' => null,
        'shiprocket_email' => null,
        'shiprocket_password' => null,
        'shiprocket_pickup' => null,
        'delhivery_token' => null,
        'delhivery_pickup' => null,
        'delhivery_test' => false,
        // The usual parcel: grams of packing, and the box in centimetres.
        'packing_grams' => 100,
        'length' => 30,
        'breadth' => 24,
        'height' => 6,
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

];
