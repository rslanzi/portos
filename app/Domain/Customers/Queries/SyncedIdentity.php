<?php

declare(strict_types=1);

namespace App\Domain\Customers\Queries;

use App\Domain\Customers\Models\CustomerAccount;
use App\Domain\Customers\Models\ExternalIdentity;

/** Looks a SaaS user up inside one installation and tenant, never across them. */
final readonly class SyncedIdentity
{
    public function find(string $installationId, ?string $tenantId, string $userId): ?ExternalIdentity
    {
        return ExternalIdentity::query()
            ->with('account')
            ->where('external_user_id', $userId)
            ->whereRelation('account', fn ($account) => $account
                ->where('installation_id', $installationId)
                ->where('account_key', CustomerAccount::keyFor($tenantId)))
            ->first();
    }
}
