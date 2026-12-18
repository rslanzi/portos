<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Enums;

enum DeliveryStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Skipped = 'skipped';
    case Failed = 'failed';
}
