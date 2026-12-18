<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Enums;

enum AuthorKind: string
{
    case Customer = 'customer';
    case Agent = 'agent';
    case System = 'system';
}
