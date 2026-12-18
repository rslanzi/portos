<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Queries;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Workspaces\Models\Workspace;
use App\Domain\Workspaces\Enums\WorkspaceRole;

final readonly class AdministeredWorkspaces
{
    public function __construct(private WorkspaceMemberships $memberships) {}

    /** @return Builder<Workspace> */
    public function for(User $user): Builder
    {
        return Workspace::query()->whereIn('id', $this->memberships->for($user)->where('role', WorkspaceRole::Admin)->select('workspace_id'));
    }
}
