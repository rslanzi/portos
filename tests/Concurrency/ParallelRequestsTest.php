<?php

declare(strict_types=1);

use Tests\Support\Parallel;
use Tests\Support\Operators;
use Tests\Support\SaasClient;
use Illuminate\Support\Facades\DB;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Customers\DTO\Requester;
use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Models\Attachment;
use App\Domain\Tickets\DTO\IdempotencyData;
use App\Domain\Shared\DTO\InstallationScope;
use App\Domain\Tickets\DTO\CreateTicketData;
use App\Domain\Tickets\Models\TicketMessage;
use App\Domain\Tickets\Enums\TicketVisibility;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Tickets\DTO\CustomerMessageData;
use App\Domain\Tickets\Actions\TakeChargeAction;
use App\Domain\Customers\Models\ExternalIdentity;
use App\Domain\Workspaces\Models\WorkspaceMember;
use App\Domain\Tickets\Actions\CreateTicketAction;
use App\Domain\Tickets\Actions\ReopenTicketAction;
use App\Domain\Tickets\Actions\RunIdempotentlyAction;
use App\Domain\Tickets\Actions\ChangeTicketStateAction;
use App\Domain\Workspaces\Actions\RemoveOperatorAction;
use App\Domain\Tickets\Database\Factories\TicketFactory;
use App\Domain\Workspaces\Exceptions\LastAdminException;
use App\Domain\Tickets\Actions\PostCustomerMessageAction;
use App\Domain\Tickets\Exceptions\InvalidUploadException;
use App\Domain\Tickets\Actions\CloseResolvedTicketsAction;
use App\Domain\Tickets\Exceptions\UnknownCategoryException;
use App\Domain\Workspaces\Actions\ChangeOperatorRoleAction;
use App\Domain\Tickets\Exceptions\TicketNotWritableException;
use App\Domain\Tickets\Exceptions\InvalidTicketTransitionException;

const WORKERS = 8;

beforeEach(function (): void {
    $this->saas = SaasClient::create();
});

// The next tests of the suite expect an empty database.
afterEach(function (): void {
    $this->truncateDatabaseTables();
});

/** @return Closure(): string */
function openTicket(SaasClient $saas, ExternalIdentity $identity, ?string $category = null): Closure
{
    $installation = $saas->installation;
    $application = $installation->application()->firstOrFail();
    $data = new CreateTicketData(
        scope: new InstallationScope($application->workspace_id, $application->id, $installation->id),
        requester: new Requester($identity->id, $identity->customer_account_id, $installation->id, false),
        categoryKey: $category ?? $saas->category->key,
        subject: 'PDF export error',
        message: 'The export does not finish.',
        visibility: TicketVisibility::Private,
        context: [],
        uploadIds: [],
    );

    return fn (): string => app(CreateTicketAction::class)->execute($data)->id;
}

it('gives distinct references to tickets opened at the same time', function (): void {
    $jobs = array_map(fn (int $user): Closure => openTicket($this->saas, $this->saas->identity((string) $user)), range(1, WORKERS));

    $results = Parallel::run($jobs);

    expect(array_column($results, 'error'))->toBe(array_fill(0, WORKERS, null))
        ->and(Ticket::query()->orderBy('reference')->pluck('reference')->all())
        ->toBe(array_map(fn (int $number): string => sprintf('SD-%06d', $number), range(1, WORKERS)));
});

it('opens one ticket when the same request arrives many times at once', function (): void {
    $identity = $this->saas->identity('1');
    $key = new IdempotencyData($this->saas->installation->id, $identity->id, 'tickets.create', 'same-key', str_repeat('a', 64));
    $open = openTicket($this->saas, $identity);
    $job = fn (): string => app(RunIdempotentlyAction::class)->execute($key, $open);

    $results = Parallel::run(array_fill(0, WORKERS, $job));

    expect(array_column($results, 'error'))->toBe(array_fill(0, WORKERS, null))
        ->and(array_unique(array_column($results, 'value')))->toBe([Ticket::query()->sole()->id]);
});

it('gives every repeat the domain error when the first attempt of a key fails', function (): void {
    $identity = $this->saas->identity('1');
    $key = new IdempotencyData($this->saas->installation->id, $identity->id, 'tickets.create', 'same-key', str_repeat('a', 64));
    $open = openTicket($this->saas, $identity, 'missing');
    // The pause keeps the key reserved while the repeats queue behind it.
    $job = fn (): string => app(RunIdempotentlyAction::class)->execute($key, function () use ($open): string {
        usleep(100_000);

        return $open();
    });

    $results = Parallel::run(array_fill(0, WORKERS, $job));

    expect(array_column($results, 'error'))->toBe(array_fill(0, WORKERS, UnknownCategoryException::class));
});

it('creates one identity for a user first seen by many requests at once', function (): void {
    $job = fn (): string => $this->saas->identity('42', 'acme')->id;

    $results = Parallel::run(array_fill(0, WORKERS, $job));

    expect(array_column($results, 'error'))->toBe(array_fill(0, WORKERS, null))
        ->and(array_unique(array_column($results, 'value')))->toBe([ExternalIdentity::query()->sole()->id]);
});

it('lets only one of two simultaneous replies take the same upload', function (): void {
    $identity = $this->saas->identity('1');
    $tickets = TicketFactory::new()->forRequester($identity, $this->saas->category)->count(2)->create();
    $upload = new Attachment;
    $upload->identity_id = $identity->id;
    $upload->storage_key = 'attachments/one';
    $upload->filename = 'log.txt';
    $upload->mime = 'text/plain';
    $upload->size = 1;
    $upload->scan_status = ScanStatus::Clean;
    $upload->expires_at = now()->addHour();
    $upload->save();

    $requester = new Requester($identity->id, $identity->customer_account_id, $this->saas->installation->id, false);

    $results = Parallel::run($tickets->map(fn (Ticket $ticket): Closure => fn (): string => app(PostCustomerMessageAction::class)
        ->execute(new CustomerMessageData($requester, $ticket->id, 'See the log', [$upload->id]))->id)->all());

    expect(array_column($results, 'error'))->toEqualCanonicalizing([null, InvalidUploadException::class])
        ->and(TicketMessage::query()->count())->toBe(1);
});

it('applies a state change once when operators repeat it at the same time', function (): void {
    $ticket = TicketFactory::new()->forRequester($this->saas->identity('1'), $this->saas->category)->createOne();
    $agent = Operators::in($ticket->workspace_id);
    $job = fn (): string => app(ChangeTicketStateAction::class)->execute($ticket->id, TicketState::Resolved, $agent->id)->id;

    $results = Parallel::run(array_fill(0, WORKERS, $job));

    expect(array_column($results, 'error'))
        ->toEqualCanonicalizing([null, ...array_fill(0, WORKERS - 1, InvalidTicketTransitionException::class)]);
    $this->assertDatabaseCount('ticket_events', 1);
});

it('keeps a ticket coherent when several operators take charge at once', function (): void {
    $ticket = TicketFactory::new()->forRequester($this->saas->identity('1'), $this->saas->category)->createOne();
    $jobs = array_map(function () use ($ticket): Closure {
        $agent = Operators::in($ticket->workspace_id);

        return fn (): string => app(TakeChargeAction::class)->execute($ticket->id, $agent->id)->id;
    }, range(1, WORKERS));

    $results = Parallel::run($jobs);

    expect(array_column($results, 'error'))->toBe(array_fill(0, WORKERS, null))
        ->and($ticket->refresh()->state)->toBe(TicketState::InProgress)
        ->and(DB::table('ticket_events')->where('event_type', 'state_changed')->count())->toBe(1);
});

it('never records a customer reply after the ticket was resolved', function (): void {
    $identity = $this->saas->identity('1');
    $agent = Operators::in($this->saas->category->workspace_id);
    $requester = new Requester($identity->id, $identity->customer_account_id, $this->saas->installation->id, false);

    foreach (range(1, 5) as $round) {
        $ticket = TicketFactory::new()->forRequester($identity, $this->saas->category)->createOne();

        [$reply, $resolve] = Parallel::run([
            fn (): string => app(PostCustomerMessageAction::class)->execute(new CustomerMessageData($requester, $ticket->id, 'One more thing', []))->id,
            fn (): string => app(ChangeTicketStateAction::class)->execute($ticket->id, TicketState::Resolved, $agent->id)->id,
        ]);

        $events = DB::table('ticket_events')->where('ticket_id', $ticket->id)->orderBy('id')->pluck('event_type')->all();
        expect($resolve['error'])->toBeNull()
            ->and($events)->toBe($reply['error'] === null ? ['replied', 'state_changed'] : ['state_changed'])
            ->and($reply['error'])->toBeIn([null, TicketNotWritableException::class]);
    }
});

it('either closes or reopens a ticket when both happen at once', function (): void {
    $identity = $this->saas->identity('1');

    foreach (range(1, 5) as $round) {
        $ticket = TicketFactory::new()->forRequester($identity, $this->saas->category)->createOne();
        $ticket->forceFill(['state' => TicketState::Resolved, 'resolved_at' => now()->subDays(8), 'last_activity_at' => now()->subDays(8)])->save();

        [$close, $reopen] = Parallel::run([
            fn (): int => app(CloseResolvedTicketsAction::class)->execute(),
            fn (): string => app(ReopenTicketAction::class)->execute($ticket->id, $identity->id)->id,
        ]);

        expect($close['error'])->toBeNull()
            ->and([$ticket->refresh()->state, $reopen['error'], $close['value']])->toBeIn([
                [TicketState::InProgress, null, '0'],
                [TicketState::Closed, InvalidTicketTransitionException::class, '1'],
            ]);
    }
});

it('refuses the second change when two administrators remove or demote each other at once', function (Closure $drop): void {
    $workspaceId = $this->saas->category->workspace_id;

    foreach (range(1, 5) as $round) {
        WorkspaceMember::query()->delete();
        Operators::in($workspaceId);
        Operators::in($workspaceId);

        $results = Parallel::run(WorkspaceMember::query()->pluck('id')
            ->map(fn (int $id): Closure => fn () => $drop($id))->all());

        expect(array_column($results, 'error'))->toEqualCanonicalizing([null, LastAdminException::class])
            ->and(WorkspaceMember::query()->where('role', WorkspaceRole::Admin)->count())->toBe(1);
    }
})->with([
    'remove' => [fn (int $id) => app(RemoveOperatorAction::class)->execute($id)],
    'demote' => [fn (int $id) => app(ChangeOperatorRoleAction::class)->execute($id, WorkspaceRole::Agent)],
]);
