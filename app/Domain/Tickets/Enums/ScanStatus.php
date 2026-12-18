<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Enums;

enum ScanStatus: string
{
    case Pending = 'pending';
    case Clean = 'clean';
    case Infected = 'infected';
}
