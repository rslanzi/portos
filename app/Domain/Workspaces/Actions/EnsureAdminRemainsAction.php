<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Actions;

use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Models\WorkspaceMember;
use App\Domain\Workspaces\Exceptions\LastAdminException;

final readonly class EnsureAdminRemainsAction
{
    /** Call inside the transaction that demotes or removes a member: it locks the administrators. */
    public function execute(WorkspaceMember $member): void
    {
        if ($member->role !== WorkspaceRole::Admin) {
            return;
        }

        $admins = WorkspaceMember::query()
            ->where('workspace_id', $member->workspace_id)
            ->where('role', WorkspaceRole::Admin)
            ->lockForUpdate()
            ->pluck('id');

        if ($admins->count() < 2) {
            throw LastAdminException::make();
        }
    }
}
