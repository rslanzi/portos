<?php

declare(strict_types=1);

namespace App\Filament\Pages\Workspaces;

use Override;
use BackedEnum;
use DateTimeZone;
use Filament\Pages\Page;
use Filament\Actions\Action;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;
use App\Filament\Support\Operator;
use Illuminate\Support\Facades\Gate;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Form;
use App\Filament\Support\DisplayFormat;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use App\Domain\Workspaces\Enums\DateFormat;
use App\Domain\Workspaces\Models\Workspace;
use App\Domain\Workspaces\DTO\DisplaySettings;
use Filament\Schemas\Components\EmbeddedSchema;
use App\Domain\Workspaces\Queries\AdministeredWorkspaces;
use App\Domain\Workspaces\Queries\WorkspaceDisplaySettings;
use App\Domain\Workspaces\Actions\SaveWorkspaceSettingsAction;

/** @property-read Schema $form */
final class Settings extends Page
{
    /** @var array<string, mixed>|null */
    public ?array $data = [];

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    #[Override]
    protected static ?int $navigationSort = 8;

    public static function canAccess(): bool
    {
        return app(AdministeredWorkspaces::class)->for(Operator::current())->exists();
    }

    public static function getNavigationGroup(): string
    {
        return __('Configuration');
    }

    public static function getNavigationLabel(): string
    {
        return __('Settings');
    }

    public function getTitle(): string
    {
        return __('Settings');
    }

    public function mount(): void
    {
        // Filament checks canAccess() only after mount().
        abort_unless(self::canAccess(), 403, __('This action is not allowed.'));

        $this->fillFrom(app(AdministeredWorkspaces::class)->for(Operator::current())->orderBy('name')->firstOrFail());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('Date and time'))
                    ->description(__('How the back office shows dates to this workspace. Data stays stored in UTC.'))
                    ->schema([
                        Select::make('workspace_id')
                            ->label(__('Workspace'))
                            ->required()
                            ->selectablePlaceholder(false)
                            ->options(fn (): array => app(AdministeredWorkspaces::class)->for(Operator::current())->orderBy('name')->pluck('name', 'id')->all())
                            ->live()
                            ->afterStateUpdated(function (?string $state): void {
                                $workspace = app(AdministeredWorkspaces::class)->for(Operator::current())->find($state);

                                if ($workspace instanceof Workspace) {
                                    $this->fillFrom($workspace);
                                }
                            }),

                        Select::make('timezone')
                            ->label(__('Time zone'))
                            ->required()
                            ->searchable()
                            ->options(array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers()))
                            ->rules([Rule::in(DateTimeZone::listIdentifiers())]),

                        Select::make('date_format')
                            ->label(__('Date format'))
                            ->required()
                            ->options(collect(DateFormat::cases())->mapWithKeys(fn (DateFormat $format): array => [$format->value => $format->label()])->all()),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label(__('Save'))
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        /** @var array{workspace_id: string, timezone: string, date_format: string} $data */
        $data = $this->form->getState();
        $workspace = Workspace::query()->findOrFail($data['workspace_id']);
        Gate::authorize('update', $workspace);

        app(SaveWorkspaceSettingsAction::class)->execute($workspace->id, new DisplaySettings($data['timezone'], DateFormat::from($data['date_format'])));

        app(DisplayFormat::class)->forget();
        Notification::make()->success()->title(__('Saved'))->send();
    }

    private function fillFrom(Workspace $workspace): void
    {
        $settings = app(WorkspaceDisplaySettings::class)->of($workspace);

        $this->form->fill(['workspace_id' => $workspace->id, 'timezone' => $settings->timezone, 'date_format' => $settings->dateFormat->value]);
    }
}
