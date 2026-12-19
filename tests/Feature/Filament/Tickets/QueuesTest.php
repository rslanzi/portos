<?php

declare(strict_types=1);

use Livewire\Livewire;
use Tests\Support\Operators;
use Tests\Support\SaasClient;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Queries\OperatorTickets;
use App\Filament\Widgets\Tickets\NeedsAttention;
use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Domain\Tickets\Database\Factories\TicketFactory;

mutates(OperatorTickets::class);

beforeEach(function (): void {
    $saas = SaasClient::create();
    $identity = $saas->identity('1');
    $make = fn (array $attributes) => tap(TicketFactory::new()->forRequester($identity, $saas->category)->createOne(), fn ($ticket) => $ticket->forceFill($attributes)->save());

    $this->fresh = $make(['last_activity_at' => now()]);
    $this->agent = Operators::in($this->fresh->workspace_id);
    $this->mine = $make(['state' => TicketState::InProgress, 'assignee_id' => $this->agent->id, 'last_activity_at' => now()->subDay()]);
    $this->waiting = $make(['state' => TicketState::WaitingCustomer, 'assignee_id' => $this->agent->id]);
    $this->resolved = $make(['state' => TicketState::Resolved, 'assignee_id' => $this->agent->id]);
    $this->closed = $make(['state' => TicketState::Closed]);
    $this->actingAs($this->agent);
});

it('splits the inbox into queues', function (string $queue, array $visible): void {
    $tickets = fn (array $names) => collect($names)->map(fn (string $name) => $this->{$name});
    $hidden = array_diff(['fresh', 'mine', 'waiting', 'resolved', 'closed'], $visible);

    Livewire::test(ListTickets::class)
        ->set('activeTab', $queue)
        ->assertCanSeeTableRecords($tickets($visible))
        ->assertCanNotSeeTableRecords($tickets($hidden));
})->with([
    'open' => ['open', ['fresh', 'mine', 'waiting']],
    'mine' => ['mine', ['mine', 'waiting']],
    'unassigned' => ['unassigned', ['fresh']],
    'waiting' => ['waiting', ['waiting']],
    'resolved' => ['resolved', ['resolved']],
    'all' => ['all', ['fresh', 'mine', 'waiting', 'resolved', 'closed']],
]);

it('opens the inbox on the open queue', function (): void {
    Livewire::test(ListTickets::class)->assertSet('activeTab', 'open');
});

it('counts unassigned tickets next to the inbox in the menu', function (): void {
    $this->resolved->forceFill(['assignee_id' => null])->save();

    expect(TicketResource::getNavigationBadge())->toBe('1');
});

it('lists what waits for an operator, urgent first and then the longest waiting', function (): void {
    Livewire::test(NeedsAttention::class)
        ->assertCanSeeTableRecords([$this->mine, $this->fresh], inOrder: true)
        ->assertCanNotSeeTableRecords([$this->waiting, $this->resolved, $this->closed]);

    $this->fresh->forceFill(['priority' => TicketPriority::Urgent])->save();

    Livewire::test(NeedsAttention::class)->assertCanSeeTableRecords([$this->fresh, $this->mine], inOrder: true);
});
