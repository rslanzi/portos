<?php

declare(strict_types=1);

namespace App\Filament\Resources\Tickets\Pages;

use Closure;
use Override;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use App\Filament\Support\Operator;
use App\Domain\Tickets\Models\Ticket;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use App\Domain\Tickets\Enums\AuthorKind;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use App\Domain\Tickets\Enums\TicketState;
use Filament\Forms\Components\FileUpload;
use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\MessageVisibility;
use App\Domain\Tickets\Actions\TakeChargeAction;
use App\Domain\Tickets\Actions\AssignTicketAction;
use App\Filament\Resources\Tickets\TicketResource;
use App\Domain\Tickets\Actions\MarkTicketReadAction;
use App\Domain\Tickets\Actions\PostAgentMessageAction;
use App\Domain\Tickets\Actions\ChangeTicketStateAction;
use App\Domain\Tickets\StateMachines\TicketStateMachine;
use App\Domain\Tickets\Actions\ChangeTicketPriorityAction;
use App\Domain\Applications\Queries\OperatorsOfApplication;

final class ViewTicket extends ViewRecord
{
    #[Override]
    protected static string $resource = TicketResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        app(MarkTicketReadAction::class)->execute($this->ticket()->id, AuthorKind::Agent, Operator::current()->id);
    }

    public function getTitle(): string
    {
        return $this->ticket()->subject;
    }

    public function getSubheading(): string
    {
        return "{$this->ticket()->reference}, {$this->ticket()->account->displayName()}";
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->change('takeCharge', __('Take charge'))
                ->icon('heroicon-m-hand-raised')
                ->visible(fn (): bool => $this->canBeTakenOn())
                ->action(fn () => $this->run(fn () => app(TakeChargeAction::class)->execute($this->ticket()->id, Operator::current()->id))),

            $this->message('reply', __('Reply to customer'), MessageVisibility::Public)
                ->icon('heroicon-m-paper-airplane')
                ->color('primary'),

            $this->message('note', __('Internal note'), MessageVisibility::Internal)
                ->icon('heroicon-m-lock-closed')
                ->color('warning')
                ->modalDescription(__('The customer never sees internal notes or their files.')),

            ActionGroup::make([
                $this->change('assign', __('Assign'))
                    ->icon('heroicon-m-user-plus')
                    ->fillForm(fn (): array => ['assignee_id' => $this->ticket()->assignee_id, 'department_id' => $this->ticket()->department_id])
                    ->schema([
                        Select::make('assignee_id')
                            ->label(__('Assignee'))
                            ->options(fn (): array => app(OperatorsOfApplication::class)->for($this->ticket()->application)->pluck('name', 'id')->all()),

                        Select::make('department_id')
                            ->label(__('Department'))
                            ->options(fn (): array => $this->ticket()->application->departments()->pluck('name', 'departments.id')->all()),
                    ])
                    ->action(fn (array $data) => $this->run(fn () => app(AssignTicketAction::class)->execute(
                        $this->ticket()->id,
                        Operator::current()->id,
                        isset($data['assignee_id']) ? (int) $data['assignee_id'] : null,
                        $data['department_id'] ?? null,
                    ))),

                $this->change('priority', __('Priority'))
                    ->icon('heroicon-m-flag')
                    ->schema([
                        Select::make('priority')
                            ->label(__('Priority'))
                            ->required()
                            ->options(array_combine(
                                array_column(TicketPriority::cases(), 'value'),
                                array_map(fn (TicketPriority $priority): string => $priority->label(), TicketPriority::cases()),
                            )),
                    ])
                    ->action(fn (array $data) => $this->run(fn () => app(ChangeTicketPriorityAction::class)->execute(
                        $this->ticket()->id,
                        TicketPriority::from($data['priority']),
                        Operator::current()->id,
                    ))),

                $this->change('state', __('Change state'))
                    ->icon('heroicon-m-arrow-path')
                    ->schema([
                        Select::make('state')
                            ->label(__('State'))
                            ->required()
                            ->options(fn (): array => collect(app(TicketStateMachine::class)->targetsFrom($this->ticket()->state))
                                ->mapWithKeys(fn (TicketState $state): array => [$state->value => $state->label()])
                                ->all()),
                    ])
                    ->action(fn (array $data) => $this->run(fn () => app(ChangeTicketStateAction::class)->execute(
                        $this->ticket()->id,
                        TicketState::from($data['state']),
                        Operator::current()->id,
                    ))),
            ])
                ->label(__('Manage'))
                ->icon('heroicon-m-ellipsis-horizontal')
                ->color('gray')
                ->button(),
        ];
    }

    /** False once the operator already holds it and work has started, and on closed tickets. */
    private function canBeTakenOn(): bool
    {
        $ticket = $this->ticket();

        return $ticket->state !== TicketState::Closed
            && ($ticket->assignee_id !== Operator::current()->id || in_array($ticket->state, [TicketState::New, TicketState::Assigned], true));
    }

    /** Every change needs the update ability and an open ticket. */
    private function change(string $name, string $label): Action
    {
        return Action::make($name)
            ->label($label)
            ->authorize(fn (): bool => Operator::current()->can('update', $this->ticket()))
            ->visible(fn (): bool => $this->ticket()->state !== TicketState::Closed);
    }

    private function message(string $name, string $label, MessageVisibility $visibility): Action
    {
        return $this->change($name, $label)
            ->slideOver()
            ->schema([
                Textarea::make('body')
                    ->label(__('Message'))
                    ->required()
                    ->maxLength(10000)
                    ->rows(8),

                FileUpload::make('files')
                    ->label(__('Attachments'))
                    ->multiple()
                    ->storeFiles(false)
                    ->maxFiles(config()->integer('support.attachments.max_files'))
                    ->maxSize(config()->integer('support.attachments.max_kilobytes'))
                    ->acceptedFileTypes(['application/pdf', 'image/png', 'image/jpeg', 'text/plain']),
            ])
            ->action(fn (array $data) => $this->run(fn () => app(PostAgentMessageAction::class)->execute(
                $this->ticket()->id,
                Operator::current()->id,
                $data['body'],
                $visibility,
                array_values($data['files'] ?? []),
            )));
    }

    /** @param Closure(): object $work */
    private function run(Closure $work): void
    {
        Operator::attempt($work);

        $this->ticket()->refresh();
        Notification::make()->success()->title(__('Saved'))->send();
    }

    private function ticket(): Ticket
    {
        $record = $this->getRecord();
        abort_unless($record instanceof Ticket, 404);

        return $record;
    }
}
