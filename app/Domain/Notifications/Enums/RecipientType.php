<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Enums;

enum RecipientType: string
{
    case Agent = 'agent';
    case Requester = 'requester';
}
