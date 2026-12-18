<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Enums\TicketEventType;
use App\Domain\Tickets\StateMachines\TicketStateMachine;

final readonly class ChangeTicketStateAction
{
    public function __construct(
        private TicketStateMachine $stateMachine,
        private RecordTicketEventAction $record,
    ) {}

    /** A null agent is the system. */
    public function execute(string $ticketId, TicketState $to, ?int $agentId): Ticket
    {
        return DB::transaction(function () use ($ticketId, $to, $agentId): Ticket {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticketId);
            $from = $ticket->state;

            $this->stateMachine->transition($ticket, $to);
            $ticket->save();
            $this->record->execute(
                $ticket,
                TicketEventType::StateChanged,
                $agentId === null ? AuthorKind::System : AuthorKind::Agent,
                $agentId,
                ['from' => $from->value, 'to' => $to->value],
            );

            return $ticket;
        });
    }
}
