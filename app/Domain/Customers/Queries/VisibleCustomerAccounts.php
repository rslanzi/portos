<?php

declare(strict_types=1);

namespace App\Domain\Customers\Queries;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Customers\Models\CustomerAccount;
use App\Domain\Applications\Queries\AccessibleApplications;

final readonly class VisibleCustomerAccounts
{
    public function __construct(private AccessibleApplications $applications) {}

    /** @return Builder<CustomerAccount> */
    public function for(User $user): Builder
    {
        return CustomerAccount::query()->whereHas('installation', fn (Builder $installation) => $installation
            ->whereIn('application_id', $this->applications->for($user)->select('applications.id')));
    }
}
