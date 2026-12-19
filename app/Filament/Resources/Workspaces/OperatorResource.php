<?php

declare(strict_types=1);

namespace App\Filament\Resources\Workspaces;

use Override;
use BackedEnum;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use App\Filament\Support\Operator;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Models\WorkspaceMember;
use App\Domain\Workspaces\Actions\RemoveOperatorAction;
use App\Domain\Workspaces\Queries\AdministeredWorkspaces;
use App\Filament\Resources\Workspaces\Pages\ListOperators;
use App\Domain\Workspaces\Actions\ChangeOperatorRoleAction;

final class OperatorResource extends Resource
{
    #[Override]
    protected static ?string $model = WorkspaceMember::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    #[Override]
    protected static ?string $slug = 'operators';

    #[Override]
    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string
    {
        return __('Configuration');
    }

    public static function getModelLabel(): string
    {
        return __('Operator');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Operators');
    }

    /** @return Builder<WorkspaceMember> */
    public static function getEloquentQuery(): Builder
    {
        return WorkspaceMember::query()->whereIn('workspace_id', app(AdministeredWorkspaces::class)->for(Operator::current())->select('id'));
    }

    /** @return array<string, string> */
    public static function roles(): array
    {
        return array_combine(
            array_column(WorkspaceRole::cases(), 'value'),
            array_map(fn (WorkspaceRole $role): string => $role->label(), WorkspaceRole::cases()),
        );
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'workspace']))
            ->columns([
                TextColumn::make('user.name')
                    ->label(__('Name'))
                    ->searchable(),

                TextColumn::make('user.email')
                    ->label(__('Email'))
                    ->searchable(),

                TextColumn::make('workspace.name')
                    ->label(__('Workspace')),

                TextColumn::make('role')
                    ->label(__('Role'))
                    ->formatStateUsing(fn (WorkspaceMember $record): string => $record->role->label()),
            ])
            ->recordActions([
                Action::make('changeRole')
                    ->label(__('Change role'))
                    ->authorize('update')
                    ->fillForm(fn (WorkspaceMember $record): array => ['role' => $record->role->value])
                    ->schema([
                        Select::make('role')
                            ->label(__('Role'))
                            ->required()
                            ->options(self::roles()),
                    ])
                    ->action(fn (WorkspaceMember $record, array $data) => Operator::attempt(
                        fn () => app(ChangeOperatorRoleAction::class)->execute($record->id, WorkspaceRole::from($data['role'])),
                    )),

                Action::make('remove')
                    ->label(__('Remove'))
                    ->color('danger')
                    ->authorize('delete')
                    ->requiresConfirmation()
                    ->action(fn (WorkspaceMember $record) => Operator::attempt(
                        fn () => app(RemoveOperatorAction::class)->execute($record->id),
                    )),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListOperators::route('/')];
    }
}
