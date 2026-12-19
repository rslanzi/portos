<?php

declare(strict_types=1);

namespace App\Filament\Resources\Workspaces;

use Override;
use BackedEnum;
use Filament\Tables\Table;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use App\Filament\Support\Operator;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Validation\Rules\Unique;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Workspaces\Models\Department;
use Filament\Schemas\Components\Utilities\Get;
use App\Domain\Workspaces\Models\WorkspaceMember;
use App\Domain\Workspaces\Actions\SaveDepartmentAction;
use App\Domain\Workspaces\Queries\AdministeredWorkspaces;
use App\Filament\Resources\Workspaces\Pages\ManageDepartments;

final class DepartmentResource extends Resource
{
    #[Override]
    protected static ?string $model = Department::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    #[Override]
    protected static ?string $slug = 'departments';

    #[Override]
    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string
    {
        return __('Configuration');
    }

    public static function getModelLabel(): string
    {
        return __('Department');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Departments');
    }

    /** @return Builder<Department> */
    public static function getEloquentQuery(): Builder
    {
        return Department::query()->whereIn('workspace_id', app(AdministeredWorkspaces::class)->for(Operator::current())->select('id'));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('workspace_id')
                ->label(__('Workspace'))
                ->required()
                ->live()
                ->disabledOn('edit')
                ->options(fn (): array => app(AdministeredWorkspaces::class)->for(Operator::current())->pluck('name', 'id')->all()),

            TextInput::make('name')
                ->label(__('Name'))
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('workspace_id', $get('workspace_id'))),

            Select::make('user_ids')
                ->label(__('Members'))
                ->multiple()
                ->options(fn (Get $get): array => WorkspaceMember::query()
                    ->where('workspace_id', $get('workspace_id'))
                    ->with('user')
                    ->get()
                    ->mapWithKeys(fn (WorkspaceMember $member): array => [$member->user_id => $member->user->name])
                    ->all()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('workspace')->withCount('users'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable(),

                TextColumn::make('workspace.name')
                    ->label(__('Workspace')),

                TextColumn::make('users_count')
                    ->label(__('Members')),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, Department $record): array => [...$data, 'user_ids' => $record->users()->pluck('users.id')->all()])
                    ->using(fn (Department $record, array $data): Department => self::save($record, $record->workspace_id, $data)),
            ]);
    }

    /** @param array<string, mixed> $data */
    public static function save(?Department $department, string $workspaceId, array $data): Department
    {
        return app(SaveDepartmentAction::class)->execute(
            $department,
            $workspaceId,
            $data['name'],
            array_values(array_map(intval(...), $data['user_ids'] ?? [])),
        );
    }

    public static function getPages(): array
    {
        return ['index' => ManageDepartments::route('/')];
    }
}
