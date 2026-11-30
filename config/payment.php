<?php

return [
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'signature_key' => env('MIDTRANS_SIGNATURE_KEY') ?: env('MIDTRANS_SERVER_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'base_url' => rtrim((string) env('MIDTRANS_BASE_URL', ''), '/'),
        'notification_url' => env('MIDTRANS_NOTIFICATION_URL'),
        'timeout' => (int) env('MIDTRANS_TIMEOUT', 10),
    ],
];
