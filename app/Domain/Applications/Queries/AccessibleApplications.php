<?php

declare(strict_types=1);

namespace App\Domain\Applications\Queries;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Applications\Models\Application;
use Illuminate\Database\Query\Builder as QueryBuilder;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;

/** Admins see their workspace; other members see assigned applications and those of their departments. */
final readonly class AccessibleApplications
{
    public function __construct(private WorkspaceMemberships $memberships) {}

    /** @return Builder<Application> */
    public function for(User $user): Builder
    {
        $adminWorkspaces = $this->memberships->for($user)->where('role', WorkspaceRole::Admin)->select('workspace_id');
        $memberWorkspaces = $this->memberships->for($user)->select('workspace_id');

        return Application::query()
            ->whereIn('workspace_id', $memberWorkspaces)
            ->where(fn (Builder $query) => $query
                ->whereIn('workspace_id', $adminWorkspaces)
                ->orWhereHas('users', fn (Builder $users) => $users->whereKey($user->id))
                ->orWhereHas('departments', fn (Builder $departments) => $departments->whereIn(
                    'departments.id',
                    fn (QueryBuilder $own) => $own->select('department_id')->from('department_users')->where('user_id', $user->id),
                )));
    }
}
