<?php

declare(strict_types=1);

namespace App\Domain\Applications\Enums;

enum CredentialScope: string
{
    case TicketsRead = 'tickets:read';
    case TicketsWrite = 'tickets:write';
}
