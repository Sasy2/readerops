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

    // docs/auth.md: Laravel verifies Supabase access tokens with the project's public keys.
    'supabase' => [
        'url' => rtrim((string) env('SUPABASE_URL'), '/'),
        // Server only: never send it to the client (#14).
        'service_role_key' => env('SUPABASE_SERVICE_ROLE_KEY'),
    ],

    // A-57: which App\Sms\SmsSender sends SMS. Only `log` exists: the course build logs SMS
    // instead of sending them (docs/architecture.md > SMS).
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),

        // C-07: shared secret the SMS provider sends in the X-Sms-Webhook-Secret header of
        // POST /api/sms/inbound. Unset means the webhook refuses every request.
        'inbound_secret' => env('SMS_INBOUND_SECRET'),

        // X-12: requests per minute to the inbound webhook from one IP address.
        'inbound_rate_limit_per_minute' => (int) env('SMS_INBOUND_RATE_LIMIT_PER_MINUTE', 30),

        // C-05: days a referral stays open before the customer gets one reminder.
        'referral_reminder_days' => (int) env('SMS_REFERRAL_REMINDER_DAYS', 7),

        // C-06: days after a sale before the customer gets one second-pair offer.
        'second_pair_offer_days' => (int) env('SMS_SECOND_PAIR_OFFER_DAYS', 30),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
