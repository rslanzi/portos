<?php

declare(strict_types=1);

namespace App\Domain\Customers\Policies;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Customers\Models\CustomerAccount;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;

final class CustomerAccountPolicy
{
    public function view(User $user, CustomerAccount $account): bool
    {
        $installation = $account->installation()->with('application')->firstOrFail();

        return Gate::forUser($user)->allows('view', $installation->application);
    }

    public function viewAny(User $user): bool
    {
        return app(WorkspaceMemberships::class)->for($user)->exists();
    }

    public function update(User $user, CustomerAccount $account): bool
    {
        $application = $account->installation()->with('application')->firstOrFail()->application;

        return app(WorkspaceMemberships::class)->roleOf($user, $application->workspace_id) === WorkspaceRole::Admin;
    }

    /** Accounts come from the SaaS. */
    public function create(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }
}
