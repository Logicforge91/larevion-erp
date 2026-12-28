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

    'notifications' => [
        'allow_log_driver' => (bool) env('NOTIFICATIONS_ALLOW_LOG_DRIVER', false),
        'sms' => [
            'driver' => env('NOTIFICATIONS_SMS_DRIVER', 'log'),
            'endpoint' => env('NOTIFICATIONS_SMS_ENDPOINT'),
            'token' => env('NOTIFICATIONS_SMS_TOKEN'),
            'from' => env('TWILIO_FROM', env('NOTIFICATIONS_SMS_FROM')),
            'account_sid' => env('TWILIO_ACCOUNT_SID', env('NOTIFICATIONS_SMS_ACCOUNT_SID')),
            'auth_token' => env('TWILIO_AUTH_TOKEN', env('NOTIFICATIONS_SMS_AUTH_TOKEN')),
            'messaging_service_sid' => env('TWILIO_MESSAGING_SERVICE_SID'),
            'status_callback' => env('TWILIO_STATUS_CALLBACK'),
        ],
        'whatsapp' => [
            'driver' => env('NOTIFICATIONS_WHATSAPP_DRIVER', 'log'),
            'endpoint' => env('NOTIFICATIONS_WHATSAPP_ENDPOINT'),
            'token' => env('WHATSAPP_ACCESS_TOKEN', env('NOTIFICATIONS_WHATSAPP_TOKEN')),
            'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
            'api_version' => env('WHATSAPP_API_VERSION'),
            'template_name' => env('WHATSAPP_TEMPLATE_NAME'),
            'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'en_US'),
        ],
    ],

];
