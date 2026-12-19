<?php

declare(strict_types=1);

namespace App\Filament\Resources\Applications;

use Override;
use BackedEnum;
use Filament\Tables\Table;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use App\Filament\Support\Operator;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Validation\Rules\Unique;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Workspaces\Models\Department;
use Filament\Schemas\Components\Utilities\Get;
use App\Domain\Applications\Models\Application;
use App\Domain\Applications\DTO\ApplicationData;
use App\Domain\Workspaces\Models\WorkspaceMember;
use App\Domain\Workspaces\Queries\AdministeredWorkspaces;
use App\Filament\Resources\Applications\Pages\EditApplication;
use App\Filament\Resources\Applications\Pages\ListApplications;
use App\Filament\Resources\Applications\Pages\CreateApplication;
use App\Filament\Resources\Applications\RelationManagers\CategoriesRelationManager;
use App\Filament\Resources\Applications\RelationManagers\InstallationsRelationManager;

final class ApplicationResource extends Resource
{
    #[Override]
    protected static ?string $model = Application::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    #[Override]
    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string
    {
        return __('Configuration');
    }

    public static function getModelLabel(): string
    {
        return __('Product');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Products');
    }

    /** @return Builder<Application> */
    public static function getEloquentQuery(): Builder
    {
        return Application::query()->whereIn('workspace_id', app(AdministeredWorkspaces::class)->for(Operator::current())->select('id'));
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
                ->maxLength(255),

            TextInput::make('slug')
                ->label(__('Identifier'))
                ->required()
                ->alphaDash()
                ->maxLength(255)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('workspace_id', $get('workspace_id'))),

            Toggle::make('active')
                ->label(__('Active'))
                ->default(true),

            Toggle::make('tenant_sharing')
                ->label(__('Allow tickets shared within a tenant')),

            Select::make('department_ids')
                ->label(__('Departments'))
                ->multiple()
                ->options(fn (Get $get): array => Department::query()->where('workspace_id', $get('workspace_id'))->pluck('name', 'id')->all()),

            Select::make('user_ids')
                ->label(__('Operators with direct access'))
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with('workspace'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable(),

                TextColumn::make('workspace.name')
                    ->label(__('Workspace')),

                IconColumn::make('active')
                    ->label(__('Active'))
                    ->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    /**
     * @param  array<string, mixed>  $data  validated form state
     */
    public static function data(array $data, string $workspaceId): ApplicationData
    {
        return new ApplicationData(
            $workspaceId,
            $data['name'],
            $data['slug'],
            (bool) $data['active'],
            (bool) $data['tenant_sharing'],
            array_values($data['department_ids'] ?? []),
            array_values(array_map(intval(...), $data['user_ids'] ?? [])),
        );
    }

    public static function getRelations(): array
    {
        return [InstallationsRelationManager::class, CategoriesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApplications::route('/'),
            'create' => CreateApplication::route('/create'),
            'edit' => EditApplication::route('/{record}/edit'),
        ];
    }
}
