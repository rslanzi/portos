<?php

declare(strict_types=1);

use Tests\Support\SaasClient;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Queries\CustomerTickets;
use App\Domain\Applications\Enums\CredentialScope;
use App\Domain\Tickets\Actions\CreateTicketAction;
use App\Domain\Tickets\Actions\ReopenTicketAction;
use App\Domain\Tickets\Actions\RunIdempotentlyAction;
use App\Domain\Tickets\Actions\PostCustomerMessageAction;

mutates(CreateTicketAction::class, PostCustomerMessageAction::class, ReopenTicketAction::class, RunIdempotentlyAction::class, CustomerTickets::class);

beforeEach(function (): void {
    $this->saas = SaasClient::create();
    $this->saas->identity('1');

    $this->open = fn (array $payload = [], ?array $headers = null): string => $this
        ->postJson('/api/v1/tickets', $this->saas->ticketPayload($payload), $headers ?? $this->saas->headers())
        ->assertCreated()
        ->json('data.id');
});

it('creates a ticket with its first message and history', function (): void {
    $this->postJson('/api/v1/tickets', $this->saas->ticketPayload(['impact' => 'high', 'context' => ['module' => 'invoices', 'password' => 'x']]), $this->saas->headers())
        ->assertCreated()
        ->assertJsonPath('data.reference', 'SD-000001')
        ->assertJsonPath('data.state', 'new')
        ->assertJsonPath('data.priority', 'normal')
        ->assertJsonPath('data.impact', 'high')
        ->assertJsonPath('data.visibility', 'private')
        ->assertJsonPath('data.category', 'bug_report')
        ->assertJsonMissingPath('data.workspace_id');

    expect(Ticket::query()->sole()->diagnostic_context)->toBe(['module' => 'invoices']);
    $this->assertDatabaseCount('ticket_messages', 1);
    $this->assertDatabaseHas('ticket_events', ['event_type' => 'created']);
});

it('numbers tickets per workspace', function (): void {
    ($this->open)();
    ($this->open)();
    $other = SaasClient::create();
    $other->identity('1');
    $this->app['auth']->forgetGuards();

    $this->postJson('/api/v1/tickets', $other->ticketPayload(), $other->headers())
        ->assertJsonPath('data.reference', 'SD-000001');

    expect(Ticket::query()->pluck('reference')->sort()->values()->all())->toBe(['SD-000001', 'SD-000001', 'SD-000002']);
});

it('rejects invalid input', function (array $payload, string $field): void {
    $this->postJson('/api/v1/tickets', $this->saas->ticketPayload($payload), $this->saas->headers())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'validation.failed')
        ->assertJsonValidationErrorFor($field);
})->with([
    'no subject' => [['subject' => ''], 'subject'],
    'long message' => [['message' => str_repeat('a', 10001)], 'message'],
    'impact' => [['impact' => 'urgent'], 'impact'],
    'too many uploads' => [['upload_ids' => ['1', '2', '3', '4', '5', '6']], 'upload_ids'],
    'query in route' => [['context' => ['route' => '/a?token=1']], 'context.route'],
]);

it('rejects a category of another application', function (): void {
    $foreign = SaasClient::create()->category;
    $foreign->forceFill(['key' => 'foreign'])->save();

    $this->postJson('/api/v1/tickets', $this->saas->ticketPayload(['category' => 'foreign']), $this->saas->headers())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'tickets.unknown_category');
});

it('requires a synced identity and an idempotency key', function (): void {
    $this->getJson('/api/v1/tickets', $this->saas->headers('unknown'))
        ->assertConflict()->assertJsonPath('code', 'customers.identity_not_synced');

    $headers = $this->saas->headers();
    unset($headers['Idempotency-Key']);
    $this->postJson('/api/v1/tickets', $this->saas->ticketPayload(), $headers)->assertJsonValidationErrorFor('idempotency_key');
});

it('syncs the identity of a user', function (): void {
    $this->putJson('/api/v1/identity', ['name' => 'New User', 'email' => 'n@example.test'], $this->saas->headers('9'))
        ->assertNoContent();

    $this->getJson('/api/v1/tickets', $this->saas->headers('9'))->assertOk()->assertJsonPath('meta.total', 0);
});

it('does not duplicate on a repeated request and refuses a reused key', function (): void {
    $headers = $this->saas->headers();
    $first = ($this->open)([], $headers);

    expect(($this->open)([], $headers))->toBe($first);
    $this->postJson('/api/v1/tickets', $this->saas->ticketPayload(['subject' => 'Something else']), $headers)
        ->assertConflict()->assertJsonPath('code', 'tickets.idempotency_conflict');
    $this->assertDatabaseCount('tickets', 1);
    $this->assertDatabaseCount('ticket_messages', 1);
});

it('keeps tickets away from other users, tenants and installations', function (Closure $intruder): void {
    $this->saas->identity('1', 'a');
    $id = ($this->open)([], $this->saas->headers('1', 'a'));
    $headers = $intruder->call($this);
    $this->app['auth']->forgetGuards();

    $this->getJson("/api/v1/tickets/{$id}", $headers)->assertNotFound()->assertJsonPath('code', 'not_found');
    $this->getJson("/api/v1/tickets/{$id}/messages", $headers)->assertNotFound();
    $this->postJson("/api/v1/tickets/{$id}/messages", ['message' => 'x'], $headers)->assertNotFound();
    $this->postJson("/api/v1/tickets/{$id}/reopen", [], $headers)->assertNotFound();
    $this->postJson("/api/v1/tickets/{$id}/read", [], $headers)->assertNotFound();
    $this->getJson('/api/v1/tickets', $headers)->assertJsonPath('meta.total', 0);
})->with([
    'same tenant, other user' => [function (): array {
        $this->saas->identity('2', 'a');

        return $this->saas->headers('2', 'a');
    }],
    'same user id, other tenant' => [function (): array {
        $this->saas->identity('1', 'b');

        return $this->saas->headers('1', 'b', tenantView: true);
    }],
    'other installation' => [function (): array {
        $other = SaasClient::create();
        $other->identity('1', 'a');

        return $other->headers('1', 'a', tenantView: true);
    }],
]);

it('shows shared tickets read-only to a tenant contact', function (): void {
    $this->saas->installation->application->forceFill(['config' => ['tenant_sharing' => true]])->save();
    $this->saas->identity('1', 'a');
    $this->saas->identity('2', 'a');

    $shared = ($this->open)(['visibility' => 'tenant'], $this->saas->headers('1', 'a'));
    ($this->open)([], $this->saas->headers('1', 'a'));
    $contact = $this->saas->headers('2', 'a', tenantView: true);

    $this->getJson('/api/v1/tickets', $contact)->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $shared);
    $this->getJson("/api/v1/tickets/{$shared}", $contact)->assertOk()->assertJsonPath('data.can_reply', false);
    $this->postJson("/api/v1/tickets/{$shared}/messages", ['message' => 'x'], $contact)->assertForbidden();
    $this->getJson('/api/v1/tickets', $this->saas->headers('2', 'a'))->assertJsonPath('meta.total', 0);
});

it('refuses tenant sharing unless the application allows it', function (): void {
    $this->saas->identity('1', 'a');

    $this->postJson('/api/v1/tickets', $this->saas->ticketPayload(['visibility' => 'tenant']), $this->saas->headers('1', 'a'))
        ->assertUnprocessable()->assertJsonPath('code', 'tickets.sharing_not_allowed');
});

it('does not let a read-only credential write', function (): void {
    $readOnly = SaasClient::create([CredentialScope::TicketsRead], $this->saas->installation);

    $this->postJson('/api/v1/tickets', $readOnly->ticketPayload(), $readOnly->headers())->assertForbidden();
    $this->getJson('/api/v1/tickets', $readOnly->headers())->assertOk();
});

it('answers unauthenticated requests with the common error format', function (): void {
    $this->getJson('/api/v1/tickets')->assertUnauthorized()->assertJsonStructure(['code', 'message', 'request_id']);
});

it('forbids a disabled user', function (): void {
    $this->saas->identity('1')->forceFill(['active' => false])->save();

    $this->getJson('/api/v1/tickets', $this->saas->headers())->assertForbidden();
});

it('lists by last activity with state filter, search and capped pages', function (): void {
    $old = ($this->open)(['subject' => 'Missing invoice']);
    $this->travel(1)->minutes();
    $new = ($this->open)();

    $this->getJson('/api/v1/tickets', $this->saas->headers())->assertJsonPath('data.0.id', $new);
    $this->getJson('/api/v1/tickets?q=invoice', $this->saas->headers())->assertJsonPath('data.0.id', $old)->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/tickets?q=SD-000002', $this->saas->headers())->assertJsonPath('data.0.id', $new);
    $this->getJson('/api/v1/tickets?q=%25', $this->saas->headers())->assertJsonPath('meta.total', 0);
    $this->getJson('/api/v1/tickets?filter[state]=closed', $this->saas->headers())->assertJsonPath('meta.total', 0);
    $this->getJson('/api/v1/tickets?per_page=101', $this->saas->headers())->assertJsonValidationErrorFor('per_page');
});

it('moves a waiting ticket back to work on a customer reply', function (): void {
    $id = ($this->open)();
    Ticket::query()->findOrFail($id)->forceFill(['state' => TicketState::WaitingCustomer])->save();

    $this->postJson("/api/v1/tickets/{$id}/messages", ['message' => 'Ecco i dati'], $this->saas->headers())->assertCreated();

    expect(Ticket::query()->findOrFail($id)->state)->toBe(TicketState::InProgress);
    $this->getJson("/api/v1/tickets/{$id}/messages", $this->saas->headers())->assertJsonPath('meta.total', 2);
});

it('refuses replies to a finished ticket and reopens only a resolved one', function (TicketState $state, int $reopenStatus): void {
    $id = ($this->open)();
    Ticket::query()->findOrFail($id)->forceFill(['state' => $state])->save();

    $this->postJson("/api/v1/tickets/{$id}/messages", ['message' => 'x'], $this->saas->headers())
        ->assertConflict()->assertJsonPath('code', 'tickets.not_writable');
    $this->postJson("/api/v1/tickets/{$id}/reopen", [], $this->saas->headers())->assertStatus($reopenStatus);
})->with([
    'resolved' => [TicketState::Resolved, 200],
    'closed' => [TicketState::Closed, 409],
]);

it('exposes the widget configuration of its application only', function (): void {
    SaasClient::create()->category->forceFill(['key' => 'foreign'])->save();

    $this->getJson('/api/v1/widget/config', $this->saas->headers())
        ->assertOk()
        ->assertJsonCount(1, 'data.categories')
        ->assertJsonPath('data.categories.0.key', 'bug_report')
        ->assertJsonPath('data.tenant_sharing', false)
        ->assertJsonPath('data.attachments.max_files', 5);
});
