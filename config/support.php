<?php

declare(strict_types=1);

return [
    'attachments' => [
        'max_files' => 5,
        'max_kilobytes' => 10240,
        'upload_ttl_hours' => 24,

        // No scanner exists yet: in production unscanned files are stored but cannot be downloaded.
        'allow_unscanned' => env('APP_ENV') !== 'production',
    ],

    'idempotency_ttl_hours' => 24,
];
