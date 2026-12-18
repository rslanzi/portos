<?php

declare(strict_types=1);

use App\Models\User;
use Tests\Support\SaasClient;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Gate;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Policies\TicketPolicy;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Tickets\Enums\MessageVisibility;
use App\Domain\Tickets\Actions\AssignTicketAction;
use App\Domain\Tickets\Actions\MarkTicketReadAction;
use App\Domain\Tickets\Jobs\CloseResolvedTicketsJob;
use App\Domain\Tickets\Actions\PostAgentMessageAction;
use App\Domain\Tickets\Actions\ChangeTicketStateAction;
use App\Domain\Tickets\Database\Factories\TicketFactory;
use App\Domain\Tickets\StateMachines\TicketStateMachine;
use App\Domain\Tickets\Actions\ChangeTicketPriorityAction;
use App\Domain\Tickets\Actions\CloseResolvedTicketsAction;
use App\Domain\Tickets\Exceptions\InvalidAssignmentException;
use App\Domain\Tickets\Exceptions\TicketNotWritableException;
use App\Domain\Workspaces\Database\Factories\DepartmentFactory;
use App\Domain\Tickets\Exceptions\InvalidTicketTransitionException;
use App\Domain\Workspaces\Database\Factories\WorkspaceMemberFactory;

mutates(PostAgentMessageAction::class, ChangeTicketStateAction::class, ChangeTicketPriorityAction::class, AssignTicketAction::class, CloseResolvedTicketsAction::class, MarkTicketReadAction::class, TicketStateMachine::class, TicketPolicy::class);

beforeEach(function (): void {
    $this->saas = SaasClient::create();
    $this->identity = $this->saas->identity('1');
    $this->ticket = TicketFactory::new()->forRequester($this->identity, $this->saas->category)->createOne();
    $this->member = function (WorkspaceRole $role = WorkspaceRole::Admin, ?string $workspaceId = null): User {
        $user = UserFactory::new()->createOne();
        WorkspaceMemberFactory::new()->for($user)->createOne(['workspace_id' => $workspaceId ?? $this->ticket->workspace_id, 'role' => $role]);

        return $user;
    };
    $this->agent = ($this->member)();
    $this->move = fn (TicketState $to): Ticket => app(ChangeTicketStateAction::class)->execute($this->ticket->id, $to, $this->agent->id);
});

it('follows the workflow and records each change', function (): void {
    ($this->move)(TicketState::InProgress);
    ($this->move)(TicketState::Resolved);
    expect($this->ticket->refresh()->resolved_at)->not->toBeNull();

    ($this->move)(TicketState::InProgress);
    expect($this->ticket->refresh()->resolved_at)->toBeNull();

    ($this->move)(TicketState::Resolved);
    $closed = ($this->move)(TicketState::Closed);

    expect($closed->closed_at)->not->toBeNull();
    $this->assertDatabaseCount('ticket_events', 5);
});

it('refuses a transition outside the workflow', function (TicketState $from, TicketState $to): void {
    $this->ticket->forceFill(['state' => $from])->save();

    ($this->move)($to);
})->with([
    [TicketState::New, TicketState::WaitingCustomer],
    [TicketState::Assigned, TicketState::Closed],
    [TicketState::Closed, TicketState::InProgress],
])->throws(InvalidTicketTransitionException::class);

it('marks the first public reply and keeps internal notes away from the customer', function (): void {
    $post = app(PostAgentMessageAction::class);
    $post->execute($this->ticket->id, $this->agent->id, 'Nota segreta', MessageVisibility::Internal);

    expect($this->ticket->refresh()->first_response_at)->toBeNull();
    $headers = $this->saas->headers();
    $this->getJson("/api/v1/tickets/{$this->ticket->id}", $headers)->assertJsonPath('data.unread', false);

    $post->execute($this->ticket->id, $this->agent->id, 'Risposta', MessageVisibility::Public);

    expect($this->ticket->refresh()->first_response_at)->not->toBeNull();
    $this->getJson("/api/v1/tickets/{$this->ticket->id}", $headers)->assertJsonPath('data.unread', true);
    $this->getJson("/api/v1/tickets/{$this->ticket->id}/messages", $headers)
        ->assertJsonPath('meta.total', 1)->assertDontSee('Nota segreta');
    $this->postJson("/api/v1/tickets/{$this->ticket->id}/read", [], $headers)->assertNoContent();
    $this->postJson("/api/v1/tickets/{$this->ticket->id}/read", [], $headers)->assertNoContent();
    $this->getJson("/api/v1/tickets/{$this->ticket->id}", $headers)->assertJsonPath('data.unread', false);
    $this->assertDatabaseCount('ticket_read_receipts', 1);
});

it('marks a new ticket as assigned without resetting a later state', function (): void {
    $assign = app(AssignTicketAction::class);

    expect($assign->execute($this->ticket->id, $this->agent->id, $this->agent->id, null)->state)->toBe(TicketState::Assigned);
    ($this->move)(TicketState::InProgress);
    expect($assign->execute($this->ticket->id, $this->agent->id, null, null)->state)->toBe(TicketState::InProgress);
});

it('refuses an assignee or department that cannot work on the product', function (string $case): void {
    $assignee = $case === 'assignee' ? ($this->member)(WorkspaceRole::Agent)->id : null;
    $department = $case === 'department' ? DepartmentFactory::new()->createOne(['workspace_id' => $this->ticket->workspace_id])->id : null;

    app(AssignTicketAction::class)->execute($this->ticket->id, $this->agent->id, $assignee, $department);
})->with(['assignee', 'department'])->throws(InvalidAssignmentException::class);

it('changes priority', function (): void {
    $ticket = app(ChangeTicketPriorityAction::class)->execute($this->ticket->id, TicketPriority::Urgent, $this->agent->id);

    expect($ticket->priority)->toBe(TicketPriority::Urgent);
});

it('does not touch a closed ticket', function (Closure $write): void {
    $this->ticket->forceFill(['state' => TicketState::Closed])->save();

    $write->call($this);
})->with([
    'message' => [fn () => app(PostAgentMessageAction::class)->execute($this->ticket->id, $this->agent->id, 'x', MessageVisibility::Public)],
    'assignment' => [fn () => app(AssignTicketAction::class)->execute($this->ticket->id, $this->agent->id, null, null)],
    'priority' => [fn () => app(ChangeTicketPriorityAction::class)->execute($this->ticket->id, TicketPriority::Low, $this->agent->id)],
])->throws(TicketNotWritableException::class);

it('closes a resolved ticket after seven days without activity', function (): void {
    ($this->move)(TicketState::Resolved);

    $this->travel(6)->days();
    CloseResolvedTicketsJob::dispatchSync();
    expect($this->ticket->refresh()->state)->toBe(TicketState::Resolved);

    $this->travel(1)->days();
    CloseResolvedTicketsJob::dispatchSync();
    expect($this->ticket->refresh()->state)->toBe(TicketState::Closed);
});

it('lets only operators of the product see and work on a ticket', function (): void {
    $unassigned = ($this->member)(WorkspaceRole::Agent);
    $outsider = UserFactory::new()->createOne();
    WorkspaceMemberFactory::new()->for($outsider)->createOne(['role' => WorkspaceRole::Admin]);

    expect(Gate::forUser($this->agent)->allows('view', $this->ticket))->toBeTrue()
        ->and(Gate::forUser($this->agent)->allows('update', $this->ticket))->toBeTrue()
        ->and(Gate::forUser($unassigned)->allows('view', $this->ticket))->toBeFalse()
        ->and(Gate::forUser($outsider)->allows('update', $this->ticket))->toBeFalse();
});
