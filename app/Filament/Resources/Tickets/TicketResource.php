<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tickets;

use Override;
use BackedEnum;
use App\Models\User;
use Filament\Tables\Table;
use Filament\Schemas\Schema;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use App\Filament\Support\Operator;
use App\Domain\Tickets\Models\Ticket;
use App\Filament\Support\TicketColors;
use Filament\Schemas\Components\Group;
use Filament\Support\Enums\FontWeight;
use App\Filament\Support\DisplayFormat;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Schemas\Components\Section;
use App\Domain\Tickets\Enums\TicketQueue;
use App\Domain\Tickets\Enums\TicketState;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Applications\Models\Category;
use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Workspaces\Models\Department;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use App\Domain\Applications\Models\Application;
use App\Domain\Tickets\Queries\OperatorTickets;
use App\Domain\Customers\Models\CustomerAccount;
use Filament\Infolists\Components\KeyValueEntry;
use App\Filament\Resources\Tickets\Pages\ViewTicket;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;
use App\Domain\Customers\Queries\VisibleCustomerAccounts;
use App\Domain\Applications\Queries\AccessibleApplications;

final class TicketResource extends Resource
{
    #[Override]
    protected static ?string $model = Ticket::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox';

    #[Override]
    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('Inbox');
    }

    public static function getNavigationGroup(): string
    {
        return __('Support');
    }

    public static function getNavigationBadge(): ?string
    {
        $user = Operator::current();
        $tickets = app(OperatorTickets::class);
        $count = $tickets->inQueue($tickets->for($user), TicketQueue::Unassigned, $user)->count();

        return $count === 0 ? null : (string) $count;
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return __('To assign');
    }

    public static function getModelLabel(): string
    {
        return __('Ticket');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Tickets');
    }

    /** @return Builder<Ticket> */
    public static function getEloquentQuery(): Builder
    {
        return app(OperatorTickets::class)->for(Operator::current());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => app(OperatorTickets::class)
                ->withUnread($query, Operator::current())
                ->with(['application', 'account', 'category', 'assignee', 'department']))
            ->columns([
                IconColumn::make('unread')
                    ->label(__('New messages'))
                    ->boolean()
                    ->trueIcon('heroicon-s-envelope')
                    ->falseIcon('heroicon-o-envelope-open')
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->tooltip(fn (bool $state): string => $state ? __('Unread message') : __('Read')),

                TextColumn::make('subject')
                    ->label(__('Subject'))
                    ->description(fn (Ticket $record): string => "{$record->reference}, {$record->category->label}")
                    ->weight(fn (Ticket $record): FontWeight => $record->getAttribute('unread') ? FontWeight::Bold : FontWeight::Medium)
                    ->searchable(['subject', 'reference'])
                    ->limit(70)
                    ->wrap(),

                TextColumn::make('account.name')
                    ->formatStateUsing(fn (Ticket $record): string => $record->account->displayName())
                    ->description(fn (Ticket $record): string => $record->application->name)
                    ->label(__('Customer')),

                TextColumn::make('state')
                    ->label(__('State'))
                    ->badge()
                    ->color(fn (TicketState $state): string => TicketColors::state($state))
                    ->formatStateUsing(fn (TicketState $state): string => $state->label()),

                TextColumn::make('priority')
                    ->label(__('Priority'))
                    ->badge()
                    ->formatStateUsing(fn (TicketPriority $state): string => $state->label())
                    ->color(fn (TicketPriority $state): string => TicketColors::priority($state)),

                TextColumn::make('assignee.name')
                    ->label(__('Assignee'))
                    ->placeholder(__('Unassigned')),

                TextColumn::make('last_activity_at')
                    ->label(__('Last activity'))
                    ->since()
                    ->dateTimeTooltip(fn (): string => app(DisplayFormat::class)->dateTime())
                    ->sortable(),
            ])
            ->defaultSort('last_activity_at', 'desc')
            ->emptyStateHeading(__('Nothing in this queue'))
            ->emptyStateDescription(__('Try another tab or remove a filter.'))
            ->emptyStateIcon('heroicon-o-check-circle')
            ->filters([
                SelectFilter::make('application_id')
                    ->label(__('Product'))
                    ->options(fn (): array => self::applications()->pluck('name', 'id')->all()),

                SelectFilter::make('customer_account_id')
                    ->label(__('Customer'))
                    ->searchable()
                    ->options(fn (): array => app(VisibleCustomerAccounts::class)->for(Operator::current())->get()
                        ->mapWithKeys(fn (CustomerAccount $account): array => [$account->id => $account->displayName()])->all()),

                SelectFilter::make('category_id')
                    ->label(__('Category'))
                    ->options(fn (): array => Category::query()
                        ->whereIn('application_id', self::applications()->pluck('id'))
                        ->pluck('label', 'id')->all()),

                SelectFilter::make('state')
                    ->label(__('State'))
                    ->options(array_combine(
                        array_column(TicketState::cases(), 'value'),
                        array_map(fn (TicketState $state): string => $state->label(), TicketState::cases()),
                    )),

                SelectFilter::make('priority')
                    ->label(__('Priority'))
                    ->options(array_combine(
                        array_column(TicketPriority::cases(), 'value'),
                        array_map(fn (TicketPriority $priority): string => $priority->label(), TicketPriority::cases()),
                    )),

                SelectFilter::make('assignee_id')
                    ->label(__('Assignee'))
                    ->options(fn (): array => User::query()
                        ->whereIn('id', self::getEloquentQuery()->select('assignee_id'))
                        ->pluck('name', 'id')->all()),

                SelectFilter::make('department_id')
                    ->label(__('Department'))
                    ->options(fn (): array => Department::query()
                        ->whereIn('workspace_id', app(WorkspaceMemberships::class)->for(Operator::current())->select('workspace_id'))
                        ->pluck('name', 'id')->all()),
            ])
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->recordUrl(fn (Ticket $record): string => self::getUrl('view', ['record' => $record]))
            ->recordActions([ViewAction::make()->iconButton()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make(__('Conversation'))
                        ->schema([
                            ViewEntry::make('conversation')
                                ->hiddenLabel()
                                ->view('tickets.conversation')
                                ->state(fn (Ticket $record) => $record->messages()->with(['attachments', 'authorIdentity', 'authorAgent'])->orderBy('id')->get()),
                        ]),

                    Section::make(__('History'))
                        ->collapsed()
                        ->schema([
                            ViewEntry::make('history')
                                ->hiddenLabel()
                                ->view('tickets.history')
                                ->state(fn (Ticket $record) => $record->events()->orderBy('id')->get()),
                        ]),
                ])->columnSpan(['lg' => 2]),

                Group::make([
                    Section::make(__('Ticket'))
                        ->inlineLabel()
                        ->schema([
                            TextEntry::make('state')
                                ->label(__('State'))
                                ->badge()
                                ->color(fn (Ticket $record): string => TicketColors::state($record->state))
                                ->formatStateUsing(fn (Ticket $record): string => $record->state->label()),

                            TextEntry::make('priority')
                                ->label(__('Priority'))
                                ->badge()
                                ->color(fn (Ticket $record): string => TicketColors::priority($record->priority))
                                ->formatStateUsing(fn (Ticket $record): string => $record->priority->label()),

                            TextEntry::make('impact')
                                ->label(__('Impact'))
                                ->placeholder('-')
                                ->formatStateUsing(fn (Ticket $record): string => $record->impact?->label() ?? '-'),

                            TextEntry::make('category.label')
                                ->label(__('Category')),

                            TextEntry::make('department.name')
                                ->label(__('Department'))
                                ->placeholder(__('Unassigned')),

                            TextEntry::make('assignee.name')
                                ->label(__('Assignee'))
                                ->placeholder(__('Unassigned')),
                        ]),

                    Section::make(__('Customer'))
                        ->inlineLabel()
                        ->collapsible()
                        ->schema([
                            TextEntry::make('account.name')
                                ->formatStateUsing(fn (Ticket $record): string => $record->account->displayName())
                                ->label(__('Customer')),

                            TextEntry::make('requester.name')
                                ->label(__('Requester')),

                            TextEntry::make('requester.email')
                                ->label(__('Email'))
                                ->copyable()
                                ->placeholder('-'),

                            TextEntry::make('application.name')
                                ->label(__('Product')),

                            TextEntry::make('installation.external_key')
                                ->label(__('Installation')),

                            KeyValueEntry::make('diagnostic_context')
                                ->label(__('Context'))
                                ->inlineLabel(false),
                        ]),
                ])->columnSpan(['lg' => 1]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTickets::route('/'),
            'view' => ViewTicket::route('/{record}'),
        ];
    }

    /** @return Builder<Application> */
    private static function applications(): Builder
    {
        return app(AccessibleApplications::class)->for(Operator::current());
    }
}
