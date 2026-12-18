<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Policies;

use App\Models\User;
use App\Domain\Workspaces\Models\Department;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;

final readonly class DepartmentPolicy
{
    public function __construct(private WorkspaceMemberships $memberships) {}

    public function view(User $user, Department $department): bool
    {
        return $this->memberships->roleOf($user, $department->workspace_id) instanceof WorkspaceRole;
    }

    public function update(User $user, Department $department): bool
    {
        return $this->memberships->roleOf($user, $department->workspace_id) === WorkspaceRole::Admin;
    }
}
