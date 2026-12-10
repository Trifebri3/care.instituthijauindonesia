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

    'care_emails' => [
        'official_it' => env('CARE_OFFICIAL_IT_EMAIL', 'dti@instituthijauindonesia.or.id'),
        'innovation' => env('CARE_INNOVATION_EMAIL', 'innovation@instituthijauindonesia.or.id'),
        'rnd' => env('CARE_RND_EMAIL', 'rnd@instituthijauindonesia.or.id'),
        'it_support' => env('CARE_IT_SUPPORT_EMAIL', 'itsupport@instituthijauindonesia.or.id'),
    ],

    'portal' => [
        'url' => rtrim((string) env('PORTAL_PROGRAM_URL', 'https://program.instituthijauindonesia.or.id'), '/'),
        'api_key' => (string) env('LMS_API_KEY', ''),
    ],

    'elearning' => [
        'url' => rtrim((string) env('ELEARNING_URL', 'https://e-learning.instituthijauindonesia.or.id'), '/'),
        'client_key' => (string) env('CARE_CLIENT_KEY', env('CARE_DEFAULT_CLIENT_KEY', 'ihi-care-integration-key')),
    ],

    'fonnte' => [
        'token' => (string) env('FONNTE_TOKEN', '14bLfhzs11EdUvkZADqA'),
        'sender' => (string) env('FONNTE_SENDER', '6287889645086'),
        'endpoint' => (string) env('FONNTE_ENDPOINT', 'https://api.fonnte.com/send'),
    ],

];
