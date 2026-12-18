<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Policies;

use App\Models\User;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Applications\Queries\AccessibleApplications;

/** Operators only. Customers are scoped by CustomerTickets. */
final readonly class TicketPolicy
{
    public function __construct(private AccessibleApplications $applications) {}

    public function view(User $user, Ticket $ticket): bool
    {
        return $this->applications->for($user)->whereKey($ticket->application_id)->exists();
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }
}
