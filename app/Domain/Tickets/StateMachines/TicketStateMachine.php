<?php

declare(strict_types=1);

namespace App\Domain\Tickets\StateMachines;

use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Exceptions\InvalidTicketTransitionException;

final class TicketStateMachine
{
    /** Changes the state and its timestamps in memory: the calling Action saves. */
    public function transition(Ticket $ticket, TicketState $to): void
    {
        if (! in_array($to, $this->allowedFrom($ticket->state), true)) {
            throw InvalidTicketTransitionException::make();
        }

        $ticket->state = $to;
        $ticket->resolved_at = match ($to) {
            TicketState::Resolved => now(),
            TicketState::Closed => $ticket->resolved_at,
            default => null,
        };
        $ticket->closed_at = $to === TicketState::Closed ? now() : null;
        $ticket->last_activity_at = now();
    }

    /** @return list<TicketState> */
    private function allowedFrom(TicketState $from): array
    {
        return match ($from) {
            TicketState::New => [TicketState::Assigned, TicketState::InProgress, TicketState::Resolved],
            TicketState::Assigned => [TicketState::InProgress, TicketState::Resolved],
            TicketState::InProgress => [TicketState::WaitingCustomer, TicketState::WaitingInternal, TicketState::Resolved],
            TicketState::WaitingCustomer, TicketState::WaitingInternal => [TicketState::InProgress, TicketState::Resolved],
            TicketState::Resolved => [TicketState::Closed, TicketState::InProgress],
            TicketState::Closed => [],
        };
    }
}
