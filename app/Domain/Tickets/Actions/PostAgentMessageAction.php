<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use App\Domain\Tickets\Models\Ticket;
use Illuminate\Support\Facades\Event;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Events\AgentReplied;
use App\Domain\Tickets\Models\TicketMessage;
use App\Domain\Tickets\Enums\TicketEventType;
use App\Domain\Tickets\Enums\MessageVisibility;
use App\Domain\Tickets\Exceptions\TicketNotWritableException;

final readonly class PostAgentMessageAction
{
    public function __construct(
        private RecordTicketEventAction $record,
        private StoreUploadAction $storeUpload,
    ) {}

    /**
     * The caller authorizes the agent with TicketPolicy and validates the files.
     *
     * @param  list<UploadedFile>  $files
     */
    public function execute(string $ticketId, int $agentId, string $body, MessageVisibility $visibility, array $files = []): TicketMessage
    {
        return DB::transaction(function () use ($ticketId, $agentId, $body, $visibility, $files): TicketMessage {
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

            foreach ($files as $file) {
                $attachment = $this->storeUpload->execute(null, $file);
                $attachment->message_id = $message->id;
                $attachment->expires_at = null;
                $attachment->save();
            }

            $isPublic = $visibility === MessageVisibility::Public;

            if ($isPublic) {
                $ticket->first_response_at ??= now();
            }

            $ticket->last_activity_at = now();
            $ticket->save();

            $this->record->execute($ticket, $isPublic ? TicketEventType::Replied : TicketEventType::NoteAdded, AuthorKind::Agent, $agentId);

            if ($isPublic) {
                Event::dispatch(new AgentReplied($ticket->id, $message->id));
            }

            return $message;
        });
    }
}
