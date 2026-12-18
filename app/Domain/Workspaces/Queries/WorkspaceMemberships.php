<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Queries;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Models\WorkspaceMember;

/** Memberships that grant anything: those in active workspaces. */
final readonly class WorkspaceMemberships
{
    /** @return Builder<WorkspaceMember> */
    public function for(User $user): Builder
    {
        return WorkspaceMember::query()
            ->where('user_id', $user->id)
            ->whereRelation('workspace', 'active', true);
    }

    public function roleOf(User $user, string $workspaceId): ?WorkspaceRole
    {
        return $this->for($user)->where('workspace_id', $workspaceId)->first()?->role;
    }
}
