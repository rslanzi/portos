<?php

declare(strict_types=1);

namespace App\Domain\Customers\Policies;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use App\Domain\Customers\Models\CustomerAccount;

final class CustomerAccountPolicy
{
    public function view(User $user, CustomerAccount $account): bool
    {
        $installation = $account->installation()->with('application')->firstOrFail();

        return Gate::forUser($user)->allows('view', $installation->application);
    }
}
