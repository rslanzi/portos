<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Enums;

enum MessageVisibility: string
{
    case Public = 'public';
    case Internal = 'internal';
}
