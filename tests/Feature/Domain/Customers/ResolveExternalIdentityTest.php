<?php

declare(strict_types=1);

use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Gate;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Customers\DTO\ExternalIdentityData;
use App\Domain\Customers\Policies\CustomerAccountPolicy;
use App\Domain\Customers\Exceptions\InactiveCustomerException;
use App\Domain\Customers\Actions\ResolveExternalIdentityAction;
use App\Domain\Customers\Exceptions\InvalidExternalIdException;
use App\Domain\Applications\Database\Factories\InstallationFactory;
use App\Domain\Workspaces\Database\Factories\WorkspaceMemberFactory;

mutates(ResolveExternalIdentityAction::class, CustomerAccountPolicy::class);

beforeEach(function (): void {
    $this->installation = InstallationFactory::new()->create();
    $this->resolve = fn (string $userId = '42', ?string $tenantId = null, ?string $installationId = null, string $name = 'Mario Demo') => app(ResolveExternalIdentityAction::class)
        ->execute(new ExternalIdentityData($installationId ?? $this->installation->id, $userId, $name, 'mario@example.test', $tenantId));
});

it('reuses the identity and refreshes its profile', function (): void {
    $first = ($this->resolve)();

    $second = ($this->resolve)(name: 'Mario Rinominato');

    expect($second->id)->toBe($first->id)->and($second->name)->toBe('Mario Rinominato');
    $this->assertDatabaseCount('external_identities', 1);
});

it('never merges equal ids across installations, tenants or letter case', function (): void {
    $ids = [
        ($this->resolve)()->id,
        ($this->resolve)(installationId: InstallationFactory::new()->create()->id)->id,
        ($this->resolve)(tenantId: 'a')->id,
        ($this->resolve)(tenantId: 'A')->id,
        ($this->resolve)(tenantId: 'installation')->id,
        ($this->resolve)(userId: 'abc')->id,
        ($this->resolve)(userId: 'ABC')->id,
    ];

    expect(array_unique($ids))->toHaveCount(7);
});

it('rejects a disabled identity or account', function (string $level): void {
    $identity = ($this->resolve)();
    $model = $level === 'identity' ? $identity : $identity->account;
    $model->forceFill(['active' => false])->save();

    ($this->resolve)();
})->with(['identity', 'account'])->throws(InactiveCustomerException::class);

it('rejects blank external ids', function (string $userId, ?string $tenantId): void {
    ($this->resolve)($userId, $tenantId);
})->with([
    'user' => [' ', null],
    'tenant' => ['42', ''],
])->throws(InvalidExternalIdException::class);

it('shows a customer account only to operators of its application', function (): void {
    $account = ($this->resolve)()->account;
    $admin = UserFactory::new()->create();
    WorkspaceMemberFactory::new()->for($admin)->create([
        'workspace_id' => $this->installation->application->workspace_id,
        'role' => WorkspaceRole::Admin,
    ]);
    $outsider = UserFactory::new()->create();
    WorkspaceMemberFactory::new()->for($outsider)->create(['role' => WorkspaceRole::Admin]);

    expect(Gate::forUser($admin)->allows('view', $account))->toBeTrue()
        ->and(Gate::forUser($outsider)->allows('view', $account))->toBeFalse();
});

it('records the tenant of a new account', function (): void {
    ($this->resolve)(tenantId: 't1');

    app(ResolveExternalIdentityAction::class)->execute(
        new ExternalIdentityData($this->installation->id, '7', 'Demo', externalTenantId: 't2', tenantName: 'Demo Srl'),
    );

    $this->assertDatabaseHas('customer_accounts', ['external_tenant_id' => 't1', 'name' => 't1']);
    $this->assertDatabaseHas('customer_accounts', ['external_tenant_id' => 't2', 'name' => 'Demo Srl']);
});
