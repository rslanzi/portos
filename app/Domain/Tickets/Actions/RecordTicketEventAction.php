<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Models\TicketEvent;
use App\Domain\Tickets\Enums\TicketEventType;

final readonly class RecordTicketEventAction
{
    /** @param array<string, string>|null $metadata identifiers and enum values only, never message content */
    public function execute(Ticket $ticket, TicketEventType $type, AuthorKind $actor, int|string|null $actorId, ?array $metadata = null): void
    {
        $event = new TicketEvent;
        $event->ticket_id = $ticket->id;
        $event->event_type = $type;
        $event->actor_kind = $actor;
        $event->actor_id = $actorId === null ? null : (string) $actorId;
        $event->metadata = $metadata;
        $event->occurred_at = now();
        $event->save();
    }
}
