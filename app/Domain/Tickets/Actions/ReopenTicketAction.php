<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Enums\TicketEventType;
use App\Domain\Tickets\Exceptions\NotRequesterException;
use App\Domain\Tickets\StateMachines\TicketStateMachine;
use App\Domain\Tickets\Exceptions\InvalidTicketTransitionException;

final readonly class ReopenTicketAction
{
    public function __construct(
        private TicketStateMachine $stateMachine,
        private RecordTicketEventAction $record,
    ) {}

    public function execute(string $ticketId, string $identityId): Ticket
    {
        return DB::transaction(function () use ($ticketId, $identityId): Ticket {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticketId);

            if ($ticket->requester_id !== $identityId) {
                throw NotRequesterException::make();
            }

            if ($ticket->state !== TicketState::Resolved) {
                throw InvalidTicketTransitionException::make();
            }

            $this->stateMachine->transition($ticket, TicketState::InProgress);
            $ticket->save();
            $this->record->execute($ticket, TicketEventType::Reopened, AuthorKind::Customer, $identityId);

            return $ticket;
        });
    }
}
