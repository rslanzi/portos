<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Policies;

use App\Models\User;
use App\Domain\Workspaces\Models\Department;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;
use App\Domain\Workspaces\Queries\AdministeredWorkspaces;

final readonly class DepartmentPolicy
{
    public function __construct(
        private WorkspaceMemberships $memberships,
        private AdministeredWorkspaces $administered,
    ) {}

    public function view(User $user, Department $department): bool
    {
        return $this->memberships->roleOf($user, $department->workspace_id) instanceof WorkspaceRole;
    }

    public function update(User $user, Department $department): bool
    {
        return $this->memberships->roleOf($user, $department->workspace_id) === WorkspaceRole::Admin;
    }

    public function viewAny(User $user): bool
    {
        return $this->administered->for($user)->exists();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /** Departments are referenced by categories and tickets. */
    public function delete(): bool
    {
        return false;
    }
}
