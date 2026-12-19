<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Tickets;

use Override;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use App\Filament\Support\Operator;
use App\Domain\Tickets\Models\Ticket;
use App\Filament\Support\TicketColors;
use App\Filament\Support\DisplayFormat;
use Filament\Tables\Columns\TextColumn;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Queries\OperatorTickets;
use App\Filament\Resources\Tickets\TicketResource;

final class NeedsAttention extends TableWidget
{
    #[Override]
    protected static ?int $sort = 2;

    #[Override]
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('To handle'))
            ->description(__('Most urgent first, then the longest waiting.'))
            ->query(fn () => app(OperatorTickets::class)->needingAction(Operator::current())->with(['account', 'application', 'assignee']))
            ->columns([
                TextColumn::make('subject')
                    ->label(__('Subject'))
                    ->description(fn (Ticket $record): string => "{$record->reference}, {$record->application->name}")
                    ->limit(70)
                    ->wrap(),

                TextColumn::make('account.name')
                    ->label(__('Customer'))
                    ->formatStateUsing(fn (Ticket $record): string => $record->account->displayName()),

                TextColumn::make('priority')
                    ->label(__('Priority'))
                    ->badge()
                    ->color(fn (TicketPriority $state): string => TicketColors::priority($state))
                    ->formatStateUsing(fn (TicketPriority $state): string => $state->label()),

                TextColumn::make('state')
                    ->label(__('State'))
                    ->badge()
                    ->color(fn (TicketState $state): string => TicketColors::state($state))
                    ->formatStateUsing(fn (TicketState $state): string => $state->label()),

                TextColumn::make('assignee.name')
                    ->label(__('Assignee'))
                    ->placeholder(__('Unassigned')),

                TextColumn::make('last_activity_at')
                    ->label(__('Last activity'))
                    ->since()
                    ->dateTimeTooltip(fn (): string => app(DisplayFormat::class)->dateTime()),
            ])
            ->recordUrl(fn (Ticket $record): string => TicketResource::getUrl('view', ['record' => $record]))
            ->paginated([10])
            ->emptyStateHeading(__('All caught up'))
            ->emptyStateDescription(__('No ticket is waiting for the team.'))
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
