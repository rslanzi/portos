<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Tickets;

use Override;
use App\Filament\Support\Operator;
use App\Domain\Tickets\Enums\TicketQueue;
use App\Domain\Tickets\Enums\TicketState;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Domain\Tickets\Queries\OperatorTickets;
use App\Filament\Resources\Tickets\TicketResource;

final class TicketStats extends StatsOverviewWidget
{
    #[Override]
    protected static ?int $sort = 1;

    /** @var int | array<string, ?int> | null */
    #[Override]
    protected int|array|null $columns = ['default' => 1, 'sm' => 2, 'xl' => 5];

    protected function getStats(): array
    {
        $tickets = app(OperatorTickets::class)->for(Operator::current());
        $in = fn (TicketState ...$states): int => (clone $tickets)->whereIn('state', $states)->count();

        $inbox = fn (TicketQueue $queue): string => TicketResource::getUrl('index', ['tab' => $queue->value]);
        $inState = fn (TicketState $state): string => TicketResource::getUrl('index', ['tab' => TicketQueue::All->value, 'filters' => ['state' => ['value' => $state->value]]]);

        return [
            Stat::make(__('New'), $in(TicketState::New))
                ->icon('heroicon-o-sparkles')
                ->color('info')
                ->description(__('Not picked up yet'))
                ->url($inState(TicketState::New)),

            Stat::make(__('In progress'), $in(TicketState::Assigned, TicketState::InProgress))
                ->icon('heroicon-o-wrench-screwdriver')
                ->description(__('Assigned or being worked on'))
                ->url($inbox(TicketQueue::Open)),

            Stat::make(__('Waiting'), $in(TicketState::WaitingCustomer, TicketState::WaitingInternal))
                ->icon('heroicon-o-clock')
                ->description(__('On the customer or a colleague'))
                ->url($inbox(TicketQueue::Waiting)),

            Stat::make(__('Resolved'), $in(TicketState::Resolved))
                ->icon('heroicon-o-check-circle')
                ->description(__('Closing after 7 quiet days'))
                ->url($inbox(TicketQueue::Resolved)),

            Stat::make(__('Unassigned'), app(OperatorTickets::class)->inQueue(clone $tickets, TicketQueue::Unassigned, Operator::current())->count())
                ->icon('heroicon-o-hand-raised')
                ->description(__('Need an owner'))
                ->url($inbox(TicketQueue::Unassigned)),
        ];
    }
}
