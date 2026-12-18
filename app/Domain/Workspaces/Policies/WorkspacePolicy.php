<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Policies;

use App\Models\User;
use App\Domain\Workspaces\Models\Workspace;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;

final readonly class WorkspacePolicy
{
    public function __construct(private WorkspaceMemberships $memberships) {}

    public function view(User $user, Workspace $workspace): bool
    {
        return $this->memberships->roleOf($user, $workspace->id) instanceof WorkspaceRole;
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $this->memberships->roleOf($user, $workspace->id) === WorkspaceRole::Admin;
    }
}
