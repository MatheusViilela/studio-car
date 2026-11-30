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

    /*
    | Background remover used to find the vehicle in each photo. Without a key
    | the app uses a fake segmenter, so development and tests spend nothing.
    | Sandbox keys ("sandbox_...") are free and watermarked.
    */
    'photoroom' => [
        'key' => env('PHOTOROOM_API_KEY'),
        'size' => env('PHOTOROOM_SIZE', 'full'),
        'cost_cents' => (int) env('PHOTOROOM_COST_CENTS', 0),
    ],

    /*
    | Image editing used to integrate the vehicle into the studio. Without a
    | key, or with OPENAI_STUDIO_INTEGRATION=false, the calculated shadow is
    | the final one. Costs are in US dollar cents, as the providers bill.
    */
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'studio_integration' => (bool) env('OPENAI_STUDIO_INTEGRATION', true),
        'image_model' => env('OPENAI_IMAGE_MODEL', 'gpt-image-2'),
        'image_quality' => env('OPENAI_IMAGE_QUALITY', 'medium'),
        'image_cost_cents' => (int) env('OPENAI_IMAGE_COST_CENTS', 6),
        'text_model' => env('OPENAI_TEXT_MODEL', 'gpt-5.4-mini'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
