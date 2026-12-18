<?php

declare(strict_types=1);

return [
    'attachments' => [
        'max_files' => 5,
        'max_kilobytes' => 10240,
        'upload_ttl_hours' => 24,

        // In production only files the scanner declared clean can be downloaded.
        'allow_unscanned' => env('APP_ENV') !== 'production',
    ],

    // Without a driver nothing is declared clean.
    'scanner' => [
        'driver' => env('SCANNER_DRIVER'),
        'host' => env('CLAMAV_HOST', 'clamav'),
        'port' => (int) env('CLAMAV_PORT', 3310),
        'timeout' => 30,
    ],

    'idempotency_ttl_hours' => 24,

    // Operators must enrol a second factor before using the back office.
    'mfa_required' => env('APP_ENV') === 'production',
];
