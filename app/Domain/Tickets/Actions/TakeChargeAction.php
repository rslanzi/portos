<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\TicketState;

final readonly class TakeChargeAction
{
    public function __construct(
        private AssignTicketAction $assign,
        private ChangeTicketStateAction $changeState,
    ) {}

    /** Assigns the ticket to the operator and starts working on it, if not started yet. */
    public function execute(string $ticketId, int $agentId): Ticket
    {
        return DB::transaction(function () use ($ticketId, $agentId): Ticket {
            $ticket = $this->assign->execute($ticketId, $agentId, $agentId, null);

            return in_array($ticket->state, [TicketState::New, TicketState::Assigned], true)
                ? $this->changeState->execute($ticketId, TicketState::InProgress, $agentId)
                : $ticket;
        });
    }
}
