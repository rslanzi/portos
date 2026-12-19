<?php

declare(strict_types=1);

namespace App\Filament\Resources\Audit;

use Override;
use BackedEnum;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use App\Filament\Support\Operator;
use Filament\Support\Icons\Heroicon;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditEntry;
use App\Filament\Support\DisplayFormat;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Workspaces\Queries\OperatorNames;
use App\Domain\Audit\Queries\VisibleAuditEntries;
use App\Filament\Resources\Audit\Pages\ListAuditEntries;

final class AuditEntryResource extends Resource
{
    #[Override]
    protected static ?string $model = AuditEntry::class;

    #[Override]
    protected static ?string $slug = 'audit';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    #[Override]
    protected static ?int $navigationSort = 9;

    public static function getNavigationLabel(): string
    {
        return __('Audit');
    }

    public static function getNavigationGroup(): string
    {
        return __('Control');
    }

    public static function getModelLabel(): string
    {
        return __('Audit entry');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Audit');
    }

    /** @return Builder<AuditEntry> */
    public static function getEloquentQuery(): Builder
    {
        return app(VisibleAuditEntries::class)->for(Operator::current());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('occurred_at')
                    ->label(__('When'))
                    ->dateTime(fn (): string => app(DisplayFormat::class)->dateTimeWithSeconds()),

                TextColumn::make('actor_id')
                    ->label(__('Operator'))
                    ->formatStateUsing(fn (int $state): string => app(OperatorNames::class)->of($state))
                    ->placeholder(__('System')),

                TextColumn::make('action')
                    ->label(__('Action'))
                    ->formatStateUsing(fn (AuditAction $state): string => $state->label()),

                TextColumn::make('subject_id')
                    ->label(__('Subject identifier')),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label(__('Action'))
                    ->options(collect(AuditAction::cases())->mapWithKeys(fn (AuditAction $action): array => [$action->value => $action->label()])->all()),
            ])
            ->defaultSort('occurred_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListAuditEntries::route('/')];
    }
}
