<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class TicketAssigned implements ShouldDispatchAfterCommit
{
    public function __construct(
        public string $ticketId,
        public int $assigneeId,
        public int $actorId,
        public string $occurrenceId,
    ) {}
}
