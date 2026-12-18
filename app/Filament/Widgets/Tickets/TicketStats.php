<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Tickets;

use App\Filament\Support\Operator;
use App\Domain\Tickets\Enums\TicketState;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Domain\Tickets\Queries\OperatorTickets;

final class TicketStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $tickets = app(OperatorTickets::class)->for(Operator::current());
        $in = fn (TicketState ...$states): int => (clone $tickets)->whereIn('state', $states)->count();

        return [
            Stat::make(__('New'), $in(TicketState::New)),
            Stat::make(__('In progress'), $in(TicketState::Assigned, TicketState::InProgress)),
            Stat::make(__('Waiting'), $in(TicketState::WaitingCustomer, TicketState::WaitingInternal)),
            Stat::make(__('Resolved'), $in(TicketState::Resolved)),
            Stat::make(__('Unassigned'), (clone $tickets)->whereNull('assignee_id')->where('state', '!=', TicketState::Closed)->count()),
        ];
    }
}
