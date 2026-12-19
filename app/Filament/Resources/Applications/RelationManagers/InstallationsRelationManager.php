<?php

declare(strict_types=1);

namespace App\Filament\Resources\Applications\RelationManagers;

use Override;
use Filament\Tables\Table;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use App\Filament\Support\DisplayFormat;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\CheckboxList;
use App\Domain\Applications\Models\Application;
use App\Domain\Applications\Models\Installation;
use App\Domain\Applications\Enums\CredentialScope;
use App\Domain\Applications\DTO\IssueApiCredentialData;
use Filament\Resources\RelationManagers\RelationManager;
use App\Domain\Applications\Enums\InstallationEnvironment;
use App\Domain\Applications\Actions\SaveInstallationAction;
use App\Domain\Applications\Actions\IssueApiCredentialAction;
use App\Domain\Applications\Actions\RevokeApiCredentialAction;

final class InstallationsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'installations';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Installations');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('external_key')
                ->label(__('Installation key'))
                ->required()
                ->maxLength(255)
                ->unique(Installation::class, 'external_key', ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('application_id', $this->application()->id)),

            Select::make('environment')
                ->label(__('Environment'))
                ->required()
                ->options(array_combine(
                    array_column(InstallationEnvironment::cases(), 'value'),
                    array_map(fn (InstallationEnvironment $environment): string => $environment->label(), InstallationEnvironment::cases()),
                )),

            Toggle::make('active')
                ->label(__('Active'))
                ->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Installation'))
            ->columns([
                TextColumn::make('external_key')
                    ->label(__('Installation key')),

                TextColumn::make('environment')
                    ->label(__('Environment'))
                    ->formatStateUsing(fn (Installation $record): string => $record->environment->label()),

                IconColumn::make('active')
                    ->label(__('Active'))
                    ->boolean(),

                TextColumn::make('tokens_max_last_used_at')
                    ->label(__('Last use'))
                    ->max('tokens', 'last_used_at')
                    ->dateTime(fn (): string => app(DisplayFormat::class)->dateTime())
                    ->placeholder('-'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(fn (array $data): Installation => $this->save(null, $data)),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(fn (Installation $record, array $data): Installation => $this->save($record, $data)),

                $this->issueCredential(),

                $this->revokeCredential(),
            ]);
    }

    /** @param array<string, mixed> $data */
    private function save(?Installation $installation, array $data): Installation
    {
        return app(SaveInstallationAction::class)->execute(
            $this->application(),
            $installation,
            $data['external_key'],
            InstallationEnvironment::from($data['environment']),
            (bool) $data['active'],
        );
    }

    private function issueCredential(): Action
    {
        return Action::make('issueCredential')
            ->label(__('New credential'))
            ->authorize('update')
            ->schema([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->maxLength(255),

                CheckboxList::make('scopes')
                    ->label(__('Permissions'))
                    ->required()
                    ->options(array_combine(
                        array_column(CredentialScope::cases(), 'value'),
                        array_map(fn (CredentialScope $scope): string => $scope->label(), CredentialScope::cases()),
                    )),

                DatePicker::make('expires_at')
                    ->label(__('Expires on'))
                    ->after('today'),
            ])
            ->action(function (Installation $record, array $data): void {
                $token = app(IssueApiCredentialAction::class)->execute(new IssueApiCredentialData(
                    $record->id,
                    $data['name'],
                    array_values(array_map(CredentialScope::from(...), $data['scopes'])),
                    filled($data['expires_at'] ?? null) ? CarbonImmutable::parse($data['expires_at']) : null,
                ));

                Notification::make()
                    ->success()
                    ->persistent()
                    ->title(__('Copy the credential now: it will not be shown again.'))
                    ->body($token->plainTextToken)
                    ->send();
            });
    }

    private function revokeCredential(): Action
    {
        return Action::make('revokeCredential')
            ->label(__('Revoke credential'))
            ->color('danger')
            ->authorize('update')
            ->schema([
                Select::make('credential_id')
                    ->label(__('Credential'))
                    ->required()
                    ->options(fn (Installation $record): array => $record->tokens()
                        ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                        ->pluck('name', 'id')
                        ->all()),
            ])
            ->action(fn (Installation $record, array $data) => app(RevokeApiCredentialAction::class)->execute($record->id, (int) $data['credential_id']));
    }

    private function application(): Application
    {
        $application = $this->getOwnerRecord();
        abort_unless($application instanceof Application, 404);

        return $application;
    }
}
