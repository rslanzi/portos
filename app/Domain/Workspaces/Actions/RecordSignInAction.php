<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Actions;

use App\Models\User;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;

final readonly class RecordSignInAction
{
    public function __construct(private WorkspaceMemberships $memberships, private RecordAuditAction $audit) {}

    /** One entry per workspace, so each administrator sees the access to their own. */
    public function execute(User $user): void
    {
        foreach ($this->memberships->for($user)->pluck('workspace_id') as $workspaceId) {
            $this->audit->execute($workspaceId, AuditAction::SignedIn, 'user', (string) $user->id);
        }
    }
}
