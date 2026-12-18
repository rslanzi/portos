<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Enums;

enum AuthorKind: string
{
    case Customer = 'customer';
    case Agent = 'agent';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Customer => __('Customer'),
            self::Agent => __('Operator'),
            self::System => __('System'),
        };
    }
}
