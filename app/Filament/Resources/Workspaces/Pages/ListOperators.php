<?php

declare(strict_types=1);

namespace App\Filament\Resources\Workspaces\Pages;

use Override;
use App\Filament\Support\Operator;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Validation\Rules\Password;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Models\WorkspaceMember;
use App\Domain\Workspaces\Actions\AddOperatorAction;
use App\Filament\Resources\Workspaces\OperatorResource;
use App\Domain\Workspaces\Queries\AdministeredWorkspaces;

final class ListOperators extends ListRecords
{
    #[Override]
    protected static string $resource = OperatorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->model(WorkspaceMember::class)
                ->createAnother(false)
                ->schema([
                    Select::make('workspace_id')
                        ->label(__('Workspace'))
                        ->required()
                        ->options(fn (): array => app(AdministeredWorkspaces::class)->for(Operator::current())->pluck('name', 'id')->all()),

                    TextInput::make('name')
                        ->label(__('Name'))
                        ->required()
                        ->maxLength(255),

                    TextInput::make('email')
                        ->label(__('Email'))
                        ->required()
                        ->email()
                        ->maxLength(255),

                    TextInput::make('password')
                        ->label(__('Password'))
                        ->password()
                        ->revealable()
                        ->rule(Password::defaults())
                        ->helperText(__('Required only for a new account.')),

                    Select::make('role')
                        ->label(__('Role'))
                        ->required()
                        ->options(OperatorResource::roles()),
                ])
                ->using(fn (array $data): mixed => Operator::attempt(fn () => app(AddOperatorAction::class)->execute(
                    $data['workspace_id'],
                    $data['name'],
                    $data['email'],
                    $data['password'] ?? null,
                    WorkspaceRole::from($data['role']),
                ))),
        ];
    }
}
