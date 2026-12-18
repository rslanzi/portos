<?php

declare(strict_types=1);

namespace App\Domain\Applications\Enums;

enum CredentialScope: string
{
    case TicketsRead = 'tickets:read';
    case TicketsWrite = 'tickets:write';

    public function label(): string
    {
        return match ($this) {
            self::TicketsRead => __('Read tickets'),
            self::TicketsWrite => __('Write tickets'),
        };
    }
}
