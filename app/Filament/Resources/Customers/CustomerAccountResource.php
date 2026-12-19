<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers;

use Override;
use BackedEnum;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use App\Filament\Support\Operator;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Customers\Models\CustomerAccount;
use App\Domain\Customers\Queries\VisibleCustomerAccounts;
use App\Domain\Customers\Actions\SetCustomerAccountActiveAction;
use App\Filament\Resources\Customers\Pages\ListCustomerAccounts;

final class CustomerAccountResource extends Resource
{
    #[Override]
    protected static ?string $model = CustomerAccount::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    #[Override]
    protected static ?string $slug = 'customers';

    #[Override]
    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string
    {
        return __('Support');
    }

    public static function getModelLabel(): string
    {
        return __('Customer');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Customers');
    }

    /** @return Builder<CustomerAccount> */
    public static function getEloquentQuery(): Builder
    {
        return app(VisibleCustomerAccounts::class)->for(Operator::current());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('installation.application')->withCount('identities'))
            ->columns([
                TextColumn::make('name')
                    ->formatStateUsing(fn (CustomerAccount $record): string => $record->displayName())
                    ->label(__('Name'))
                    ->searchable(),

                TextColumn::make('installation.application.name')
                    ->label(__('Product')),

                TextColumn::make('installation.external_key')
                    ->label(__('Installation')),

                TextColumn::make('identities_count')
                    ->label(__('Users')),

                IconColumn::make('active')
                    ->label(__('Active'))
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('toggle')
                    ->label(fn (CustomerAccount $record): string => $record->active ? __('Disable') : __('Enable'))
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->action(fn (CustomerAccount $record) => app(SetCustomerAccountActiveAction::class)->execute($record->id, ! $record->active)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCustomerAccounts::route('/')];
    }
}
