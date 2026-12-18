<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Tickets\Models\Ticket;
use Illuminate\Support\Facades\Event;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Models\TicketMessage;
use App\Domain\Tickets\Enums\TicketEventType;
use App\Domain\Tickets\Events\CustomerReplied;
use App\Domain\Tickets\DTO\CustomerMessageData;
use App\Domain\Tickets\Exceptions\NotRequesterException;
use App\Domain\Tickets\StateMachines\TicketStateMachine;
use App\Domain\Tickets\Exceptions\TicketNotWritableException;

final readonly class PostCustomerMessageAction
{
    public function __construct(
        private TicketStateMachine $stateMachine,
        private AttachUploadsAction $attachUploads,
        private RecordTicketEventAction $record,
    ) {}

    public function execute(CustomerMessageData $data): TicketMessage
    {
        return DB::transaction(function () use ($data): TicketMessage {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($data->ticketId);
            $identityId = $data->requester->identityId;

            if ($ticket->requester_id !== $identityId) {
                throw NotRequesterException::make();
            }

            if (! $ticket->state->acceptsCustomerReply()) {
                throw TicketNotWritableException::make();
            }

            $message = new TicketMessage;
            $message->ticket_id = $ticket->id;
            $message->author_kind = AuthorKind::Customer;
            $message->author_identity_id = $identityId;
            $message->body = $data->message;
            $message->save();

            $this->attachUploads->execute($message, $identityId, $data->uploadIds);
            $this->record->execute($ticket, TicketEventType::Replied, AuthorKind::Customer, $identityId);

            if ($ticket->state === TicketState::WaitingCustomer) {
                $this->stateMachine->transition($ticket, TicketState::InProgress);
            }

            $ticket->last_activity_at = now();
            $ticket->save();

            Event::dispatch(new CustomerReplied($ticket->id, $message->id));

            return $message;
        });
    }
}
