<?php

declare(strict_types=1);

namespace App\Domain\Customers\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Customers\Models\CustomerAccount;

final readonly class SetCustomerAccountActiveAction
{
    public function __construct(private RecordAuditAction $audit) {}

    /** A disabled account is refused by the API for all of its users. */
    public function execute(string $accountId, bool $active): void
    {
        $account = CustomerAccount::query()->with('installation.application')->findOrFail($accountId);
        $account->active = $active;
        $account->save();

        $this->audit->execute(
            $account->installation->application->workspace_id,
            $active ? AuditAction::CustomerAccountEnabled : AuditAction::CustomerAccountDisabled,
            'customer_account',
            $account->id,
        );
    }
}
