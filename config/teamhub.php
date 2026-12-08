<?php

return [
    'portal_name' => 'TEAMHUB',
    'descriptor' => 'Central Staff Management & Employee Engagement Portal',
    'tagline' => 'ONE TEAM. THREE COMPANIES. ONE HUB.',
    'setup_secret' => env('TEAMHUB_SETUP_SECRET'),
    'retention_years' => (int) env('TEAMHUB_RETENTION_YEARS', 3),
    'dpo' => [
        'name' => env('TEAMHUB_DPO_NAME', 'Group Data Protection Officer'),
        'email' => env('TEAMHUB_DPO_EMAIL', 'dpo@company.com'),
        'phone' => env('TEAMHUB_DPO_PHONE', ''),
    ],
    'whatsapp' => [
        'mode' => env('WHATSAPP_MODE', 'direct_app'),
        'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        'daily_limit' => (int) env('WHATSAPP_DAILY_LIMIT', 250),
    ],
    'sms' => [
        'provider' => env('SMS_PROVIDER', 'termii'),
        'api_key' => env('SMS_API_KEY'),
        'sender_id' => env('SMS_SENDER_ID'),
        'endpoint' => env('SMS_ENDPOINT', 'https://v3.api.termii.com'),
    ],
];
