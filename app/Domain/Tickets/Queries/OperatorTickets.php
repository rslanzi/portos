<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Queries;

use App\Models\User;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\AuthorKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use App\Domain\Applications\Queries\AccessibleApplications;

/** The tickets an operator may see: every back office list and count starts here. */
final readonly class OperatorTickets
{
    public function __construct(private AccessibleApplications $applications) {}

    /** @return Builder<Ticket> */
    public function for(User $user): Builder
    {
        return Ticket::query()->whereIn('tickets.application_id', $this->applications->for($user)->select('applications.id'));
    }

    /**
     * Adds `unread`: the customer wrote after the operator last opened the ticket.
     *
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function withUnread(Builder $query, User $user): Builder
    {
        return $query->withExists(['messages as unread' => fn (Builder $messages) => $messages
            ->where('author_kind', AuthorKind::Customer)
            ->whereNotExists(fn (QueryBuilder $receipts) => $receipts
                ->from('ticket_read_receipts')
                ->whereColumn('ticket_read_receipts.ticket_id', 'ticket_messages.ticket_id')
                ->where('reader_kind', AuthorKind::Agent->value)
                ->where('reader_id', (string) $user->id)
                ->whereColumn('last_read_message_id', '>=', 'ticket_messages.id'))]);
    }
}
