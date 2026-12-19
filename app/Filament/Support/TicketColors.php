<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Enums\TicketPriority;

/** Panel colors of ticket values: presentation only, so the enums stay framework agnostic. */
final class TicketColors
{
    public static function state(TicketState $state): string
    {
        return match ($state) {
            TicketState::New => 'info',
            TicketState::Assigned, TicketState::InProgress => 'primary',
            TicketState::WaitingCustomer, TicketState::WaitingInternal => 'warning',
            TicketState::Resolved => 'success',
            TicketState::Closed => 'gray',
        };
    }

    public static function priority(TicketPriority $priority): string
    {
        return match ($priority) {
            TicketPriority::Urgent => 'danger',
            TicketPriority::High => 'warning',
            default => 'gray',
        };
    }
}
