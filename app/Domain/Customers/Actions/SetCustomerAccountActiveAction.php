<?php

declare(strict_types=1);

namespace App\Domain\Customers\Actions;

use App\Domain\Customers\Models\CustomerAccount;

final readonly class SetCustomerAccountActiveAction
{
    /** A disabled account is refused by the API for all of its users. */
    public function execute(string $accountId, bool $active): void
    {
        $account = CustomerAccount::query()->findOrFail($accountId);
        $account->active = $active;
        $account->save();
    }
}
