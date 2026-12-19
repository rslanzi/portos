<?php

declare(strict_types=1);

use Livewire\Livewire;
use Tests\Support\Operators;
use Tests\Support\SaasClient;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Workspaces\Actions\AddOperatorAction;
use App\Filament\Resources\Audit\AuditEntryResource;
use App\Domain\Workspaces\Actions\RemoveOperatorAction;
use App\Filament\Resources\Audit\Pages\ListAuditEntries;
use App\Domain\Audit\Exceptions\AuditIsImmutableException;
use App\Domain\Applications\Actions\RevokeApiCredentialAction;

mutates(RecordAuditAction::class);

beforeEach(function (): void {
    $this->saas = SaasClient::create();
    $this->workspaceId = $this->saas->installation->application->workspace_id;
    $this->admin = Operators::in($this->workspaceId);
});

it('records who added and removed operators and revoked credentials', function (): void {
    $this->actingAs($this->admin);

    $member = app(AddOperatorAction::class)->execute($this->workspaceId, 'Newcomer', 'newcomer@example.test', 'long-password', WorkspaceRole::Agent);
    app(RemoveOperatorAction::class)->execute($member->id);
    app(RevokeApiCredentialAction::class)->execute($this->saas->installation->id, $this->saas->installation->tokens()->sole()->id);

    $entries = AuditEntry::query()->where('actor_id', $this->admin->id)->get();
    expect($entries->pluck('action')->all())->toContain(AuditAction::OperatorAdded, AuditAction::OperatorRemoved, AuditAction::CredentialRevoked)
        ->and($entries->pluck('workspace_id')->unique()->all())->toBe([$this->workspaceId])
        ->and($entries->toJson())->not->toContain('newcomer@example.test')->not->toContain('long-password');
});

it('records sign ins', function (): void {
    auth()->login($this->admin);

    expect(AuditEntry::query()->where('action', AuditAction::SignedIn)->sole()->actor_id)->toBe($this->admin->id);
});

it('cannot be rewritten', function (Closure $change): void {
    app(RecordAuditAction::class)->execute($this->workspaceId, AuditAction::SignedIn, 'user', '1');

    $change(AuditEntry::query()->where('action', AuditAction::SignedIn)->sole());
})->with([
    'update' => [fn (AuditEntry $entry) => $entry->forceFill(['action' => AuditAction::OperatorAdded])->save()],
    'delete' => [fn (AuditEntry $entry) => $entry->delete()],
])->throws(AuditIsImmutableException::class);

it('shows each administrator only the own workspace, read only', function (): void {
    app(RecordAuditAction::class)->execute($this->workspaceId, AuditAction::SignedIn, 'user', '1');
    $other = SaasClient::create()->installation->application->workspace_id;
    app(RecordAuditAction::class)->execute($other, AuditAction::SignedIn, 'user', '2');
    $this->actingAs($this->admin);

    Livewire::test(ListAuditEntries::class)
        ->assertCanSeeTableRecords(AuditEntry::query()->where('workspace_id', $this->workspaceId)->get())
        ->assertCanNotSeeTableRecords(AuditEntry::query()->where('workspace_id', $other)->get());

    $this->actingAs(Operators::in($this->workspaceId, WorkspaceRole::Agent))->get(AuditEntryResource::getUrl())->assertForbidden();
});
