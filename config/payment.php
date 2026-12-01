<?php

$isProduction = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);
$defaultBaseUrl = $isProduction
    ? 'https://api.midtrans.com'
    : 'https://api.sandbox.midtrans.com';

return [
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'signature_key' => env('MIDTRANS_SIGNATURE_KEY') ?: env('MIDTRANS_SERVER_KEY'),
        'is_production' => $isProduction,
        'base_url' => rtrim((string) (env('MIDTRANS_BASE_URL') ?: $defaultBaseUrl), '/'),
        'notification_url' => env('MIDTRANS_NOTIFICATION_URL'),
        'timeout' => (int) env('MIDTRANS_TIMEOUT', 10),
        'qris_expiry_minutes' => (int) env('MIDTRANS_QRIS_EXPIRY_MINUTES', 15),
        'va_expiry_minutes' => (int) env('MIDTRANS_VA_EXPIRY_MINUTES', 1440),
    ],
];
