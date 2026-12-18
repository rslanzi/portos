<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketEventType;
use App\Domain\Tickets\Exceptions\TicketNotWritableException;

final readonly class ChangeTicketPriorityAction
{
    public function __construct(private RecordTicketEventAction $record) {}

    public function execute(string $ticketId, TicketPriority $priority, int $agentId): Ticket
    {
        return DB::transaction(function () use ($ticketId, $priority, $agentId): Ticket {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticketId);

            if ($ticket->state === TicketState::Closed) {
                throw TicketNotWritableException::make();
            }

            $ticket->priority = $priority;
            $ticket->last_activity_at = now();
            $ticket->save();

            $this->record->execute($ticket, TicketEventType::PriorityChanged, AuthorKind::Agent, $agentId, ['to' => $priority->value]);

            return $ticket;
        });
    }
}
