<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Domain\Tickets\Models\Ticket;
use Illuminate\Support\Facades\Event;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Enums\TicketEventType;
use App\Domain\Tickets\Events\TicketAssigned;
use App\Domain\Applications\Models\Application;
use App\Domain\Tickets\StateMachines\TicketStateMachine;
use App\Domain\Applications\Queries\AccessibleApplications;
use App\Domain\Tickets\Exceptions\InvalidAssignmentException;
use App\Domain\Tickets\Exceptions\TicketNotWritableException;

final readonly class AssignTicketAction
{
    public function __construct(
        private AccessibleApplications $applications,
        private TicketStateMachine $stateMachine,
        private RecordTicketEventAction $record,
    ) {}

    /** Sets assignee (null unassigns) and, when given, moves the ticket to another department of the product. */
    public function execute(string $ticketId, int $agentId, ?int $assigneeId, ?string $departmentId): Ticket
    {
        return DB::transaction(function () use ($ticketId, $agentId, $assigneeId, $departmentId): Ticket {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticketId);

            if ($ticket->state === TicketState::Closed) {
                throw TicketNotWritableException::make();
            }

            $this->ensureCanWorkOn($ticket, $assigneeId, $departmentId);
            $isNewAssignee = $assigneeId !== null && $assigneeId !== $ticket->assignee_id;
            $ticket->assignee_id = $assigneeId;
            $ticket->department_id = $departmentId ?? $ticket->department_id;

            if ($assigneeId !== null && $ticket->state === TicketState::New) {
                $this->stateMachine->transition($ticket, TicketState::Assigned);
            }

            $ticket->last_activity_at = now();
            $ticket->save();

            $this->record->execute($ticket, TicketEventType::Assigned, AuthorKind::Agent, $agentId, [
                'assignee_id' => (string) $assigneeId,
                'department_id' => (string) $ticket->department_id,
            ]);

            if ($isNewAssignee) {
                Event::dispatch(new TicketAssigned($ticket->id, $assigneeId, $agentId, (string) Str::ulid()));
            }

            return $ticket;
        });
    }

    private function ensureCanWorkOn(Ticket $ticket, ?int $assigneeId, ?string $departmentId): void
    {
        $application = Application::query()->findOrFail($ticket->application_id);

        if ($departmentId !== null && ! $application->departments()->whereKey($departmentId)->exists()) {
            throw InvalidAssignmentException::make();
        }

        if ($assigneeId !== null && ! $this->applications->for(User::query()->findOrFail($assigneeId))->whereKey($application->id)->exists()) {
            throw InvalidAssignmentException::make();
        }
    }
}
