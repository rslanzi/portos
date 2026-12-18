<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Enums;

enum TicketVisibility: string
{
    case Private = 'private';
    case Tenant = 'tenant';
}
