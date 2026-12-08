<?php

return [
    'portal_name' => 'TEAMHUB',
    'descriptor' => 'Central Staff Management & Employee Engagement Portal',
    'tagline' => 'ONE TEAM. THREE COMPANIES. ONE HUB.',
    'demo_mode' => env('TEAMHUB_DEMO_MODE', true),
    'retention_years' => (int) env('TEAMHUB_RETENTION_YEARS', 3),
    'dpo' => [
        'name' => env('TEAMHUB_DPO_NAME', 'Group Data Protection Officer'),
        'email' => env('TEAMHUB_DPO_EMAIL', 'dpo@teamhub.ng'),
        'phone' => env('TEAMHUB_DPO_PHONE', '+234 (0) 800-TEAMHUB'),
    ],
    'whatsapp' => [
        'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        'daily_limit' => (int) env('WHATSAPP_DAILY_LIMIT', 250),
    ],
];
