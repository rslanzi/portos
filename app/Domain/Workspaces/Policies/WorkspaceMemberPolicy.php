<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Policies;

use App\Models\User;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Models\WorkspaceMember;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;
use App\Domain\Workspaces\Queries\AdministeredWorkspaces;

final readonly class WorkspaceMemberPolicy
{
    public function __construct(
        private WorkspaceMemberships $memberships,
        private AdministeredWorkspaces $administered,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->administered->for($user)->exists();
    }

    public function view(User $user, WorkspaceMember $member): bool
    {
        return $this->update($user, $member);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, WorkspaceMember $member): bool
    {
        return $this->memberships->roleOf($user, $member->workspace_id) === WorkspaceRole::Admin;
    }

    public function delete(User $user, WorkspaceMember $member): bool
    {
        return $this->update($user, $member);
    }
}
