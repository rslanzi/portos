<?php

declare(strict_types=1);

namespace App\Domain\Applications\Policies;

use App\Models\User;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Applications\Models\Application;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;
use App\Domain\Workspaces\Queries\AdministeredWorkspaces;
use App\Domain\Applications\Queries\AccessibleApplications;

final readonly class ApplicationPolicy
{
    public function __construct(
        private WorkspaceMemberships $memberships,
        private AccessibleApplications $applications,
        private AdministeredWorkspaces $administered,
    ) {}

    public function view(User $user, Application $application): bool
    {
        return $this->applications->for($user)->whereKey($application->id)->exists();
    }

    public function update(User $user, Application $application): bool
    {
        return $this->memberships->roleOf($user, $application->workspace_id) === WorkspaceRole::Admin;
    }

    /** Product configuration is for administrators. */
    public function viewAny(User $user): bool
    {
        return $this->administered->for($user)->exists();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function delete(): bool
    {
        return false;
    }
}
