<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tickets\Pages;

use Override;
use App\Filament\Support\Operator;
use App\Domain\Tickets\Enums\TicketQueue;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Tickets\Queries\OperatorTickets;
use App\Filament\Resources\Tickets\TicketResource;

final class ListTickets extends ListRecords
{
    #[Override]
    protected static string $resource = TicketResource::class;

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $user = Operator::current();
        $tickets = app(OperatorTickets::class);

        return collect(TicketQueue::cases())->mapWithKeys(fn (TicketQueue $queue): array => [
            $queue->value => Tab::make($queue->label())
                ->badge($queue === TicketQueue::All ? null : $tickets->inQueue($tickets->for($user), $queue, $user)->count())
                ->modifyQueryUsing(fn (Builder $query) => $tickets->inQueue($query, $queue, $user)),
        ])->all();
    }

    public function getDefaultActiveTab(): string
    {
        return TicketQueue::Open->value;
    }
}
