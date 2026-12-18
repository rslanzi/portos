<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Queries;

use App\Domain\Tickets\Models\Ticket;
use App\Domain\Customers\DTO\Requester;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Enums\TicketState;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Tickets\Enums\TicketVisibility;
use App\Domain\Tickets\Enums\MessageVisibility;
use Illuminate\Database\Query\Builder as QueryBuilder;

/** The only door to a customer's tickets: every read of the widget API starts here. */
final readonly class CustomerTickets
{
    /** @return Builder<Ticket> */
    public function for(Requester $requester): Builder
    {
        return Ticket::query()
            ->select('tickets.*')
            ->where('installation_id', $requester->installationId)
            ->where('customer_account_id', $requester->accountId)
            ->where(fn (Builder $query) => $query
                ->where('requester_id', $requester->identityId)
                ->when($requester->tenantView, fn (Builder $shared) => $shared->orWhere('visibility', TicketVisibility::Tenant)))
            ->with('category:id,key')
            ->withExists(['messages as unread' => fn (Builder $messages) => $messages
                ->where('author_kind', AuthorKind::Agent)
                ->where('visibility', MessageVisibility::Public)
                ->whereNotExists(fn (QueryBuilder $receipts) => $receipts
                    ->from('ticket_read_receipts')
                    ->whereColumn('ticket_read_receipts.ticket_id', 'ticket_messages.ticket_id')
                    ->where('reader_kind', AuthorKind::Customer->value)
                    ->where('reader_id', $requester->identityId)
                    ->whereColumn('last_read_message_id', '>=', 'ticket_messages.id'))]);
    }

    /** @return Builder<Ticket> */
    public function search(Requester $requester, ?TicketState $state, ?string $term): Builder
    {
        $like = '%' . addcslashes((string) $term, '%_\\') . '%';

        return $this->for($requester)
            ->when($state, fn (Builder $query) => $query->where('state', $state))
            ->when($term, fn (Builder $query) => $query->where(fn (Builder $match) => $match
                ->where('subject', 'like', $like)
                ->orWhere('reference', 'like', $like)))
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id');
    }
}
