<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class TicketOpened implements ShouldDispatchAfterCommit
{
    public function __construct(
        public string $ticketId,
    ) {}
}
