<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Queries;

use Illuminate\Database\Eloquent\Builder;
use App\Domain\Tickets\Models\TicketMessage;
use App\Domain\Tickets\Enums\MessageVisibility;

/** What a customer may read of a ticket already resolved through CustomerTickets. */
final readonly class PublicMessages
{
    /** @return Builder<TicketMessage> */
    public function of(string $ticketId): Builder
    {
        return TicketMessage::query()
            ->where('ticket_id', $ticketId)
            ->where('visibility', MessageVisibility::Public)
            ->with(['attachments', 'authorIdentity:id,name', 'authorAgent:id,name'])
            ->orderBy('id');
    }
}
