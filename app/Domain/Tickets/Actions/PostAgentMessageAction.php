<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Models\TicketMessage;
use App\Domain\Tickets\Enums\TicketEventType;
use App\Domain\Tickets\Enums\MessageVisibility;
use App\Domain\Tickets\Exceptions\TicketNotWritableException;

final readonly class PostAgentMessageAction
{
    public function __construct(private RecordTicketEventAction $record) {}

    /** The caller authorizes the agent with TicketPolicy. */
    public function execute(string $ticketId, int $agentId, string $body, MessageVisibility $visibility): TicketMessage
    {
        return DB::transaction(function () use ($ticketId, $agentId, $body, $visibility): TicketMessage {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticketId);

            if ($ticket->state === TicketState::Closed) {
                throw TicketNotWritableException::make();
            }

            $message = new TicketMessage;
            $message->ticket_id = $ticket->id;
            $message->author_kind = AuthorKind::Agent;
            $message->author_agent_id = $agentId;
            $message->visibility = $visibility;
            $message->body = $body;
            $message->save();

            $isPublic = $visibility === MessageVisibility::Public;

            if ($isPublic) {
                $ticket->first_response_at ??= now();
            }

            $ticket->last_activity_at = now();
            $ticket->save();

            $this->record->execute($ticket, $isPublic ? TicketEventType::Replied : TicketEventType::NoteAdded, AuthorKind::Agent, $agentId);

            return $message;
        });
    }
}
