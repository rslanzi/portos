<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Enums;

/** The ways an operator slices the inbox. */
enum TicketQueue: string
{
    case Open = 'open';
    case Mine = 'mine';
    case Unassigned = 'unassigned';
    case Waiting = 'waiting';
    case Resolved = 'resolved';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::Open => __('Open'),
            self::Mine => __('Mine'),
            self::Unassigned => __('To assign'),
            self::Waiting => __('Waiting'),
            self::Resolved => __('Resolved'),
            self::All => __('All'),
        };
    }
}
