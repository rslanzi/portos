<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Policies;

use App\Models\User;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;
use App\Domain\Applications\Queries\AccessibleApplications;

/** Operators only. Customers are scoped by CustomerTickets. */
final readonly class TicketPolicy
{
    public function __construct(
        private AccessibleApplications $applications,
        private WorkspaceMemberships $memberships,
    ) {}

    public function view(User $user, Ticket $ticket): bool
    {
        return $this->applications->for($user)->whereKey($ticket->application_id)->exists();
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function viewAny(User $user): bool
    {
        return $this->memberships->for($user)->exists();
    }

    /** Tickets are opened by customers and never deleted. */
    public function create(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }
}
