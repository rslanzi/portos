<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Queries;

use App\Models\User;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Enums\TicketQueue;
use App\Domain\Tickets\Enums\TicketState;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Tickets\Enums\TicketPriority;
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
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function inQueue(Builder $query, TicketQueue $queue, User $user): Builder
    {
        $finished = [TicketState::Resolved, TicketState::Closed];

        return match ($queue) {
            TicketQueue::Open => $query->whereNotIn('state', $finished),
            TicketQueue::Mine => $query->where('assignee_id', $user->id)->whereNotIn('state', $finished),
            TicketQueue::Unassigned => $query->whereNull('assignee_id')->whereNotIn('state', $finished),
            TicketQueue::Waiting => $query->whereIn('state', [TicketState::WaitingCustomer, TicketState::WaitingInternal]),
            TicketQueue::Resolved => $query->where('state', TicketState::Resolved),
            TicketQueue::All => $query,
        };
    }

    /**
     * Tickets where the next move is the team's: most urgent first, then the longest waiting.
     *
     * @return Builder<Ticket>
     */
    public function needingAction(User $user): Builder
    {
        $ascending = [TicketPriority::Low, TicketPriority::Normal, TicketPriority::High, TicketPriority::Urgent];

        return $this->for($user)
            ->whereIn('state', [TicketState::New, TicketState::Assigned, TicketState::InProgress, TicketState::WaitingInternal])
            ->orderByRaw('FIELD(priority, ?, ?, ?, ?) DESC', array_column($ascending, 'value'))
            ->orderBy('last_activity_at');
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
