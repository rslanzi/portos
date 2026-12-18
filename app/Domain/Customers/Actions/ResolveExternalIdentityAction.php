<?php

declare(strict_types=1);

namespace App\Domain\Customers\Actions;

use App\Domain\Customers\Models\CustomerAccount;
use App\Domain\Customers\Models\ExternalIdentity;
use App\Domain\Customers\DTO\ExternalIdentityData;
use App\Domain\Customers\Exceptions\InactiveCustomerException;
use App\Domain\Customers\Exceptions\InvalidExternalIdException;

/**
 * Finds or creates the account and identity of a SaaS user and refreshes the profile.
 *
 * Call it outside a transaction: createOrFirst() relies on reading a row committed by a concurrent
 * request, which MySQL's repeatable read hides. An account left without identities is harmless.
 */
final readonly class ResolveExternalIdentityAction
{
    public function execute(ExternalIdentityData $data): ExternalIdentity
    {
        if (trim($data->externalUserId) === '' || ($data->externalTenantId !== null && trim($data->externalTenantId) === '')) {
            throw InvalidExternalIdException::make();
        }

        $account = $this->account($data);
        $identity = ExternalIdentity::query()->createOrFirst(
            ['customer_account_id' => $account->id, 'external_user_id' => $data->externalUserId],
            ['name' => $data->name, 'email' => $data->email],
        );

        if (! $account->active || ! $identity->active) {
            throw InactiveCustomerException::make();
        }

        $identity->name = $data->name;
        $identity->email = $data->email;
        $identity->save();

        return $identity->setRelation('account', $account);
    }

    private function account(ExternalIdentityData $data): CustomerAccount
    {
        return CustomerAccount::query()->createOrFirst(
            ['installation_id' => $data->installationId, 'account_key' => CustomerAccount::keyFor($data->externalTenantId)],
            ['external_tenant_id' => $data->externalTenantId, 'name' => $data->tenantName ?? $data->externalTenantId ?? 'default'],
        );
    }
}
