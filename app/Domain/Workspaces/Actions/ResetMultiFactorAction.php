<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Workspaces\Queries\WorkspaceMemberships;

final readonly class ResetMultiFactorAction
{
    public function __construct(private WorkspaceMemberships $memberships, private RecordAuditAction $audit) {}

    /** For a lost device: the operator enrols again at the next sign in. */
    public function execute(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->saveAppAuthenticationSecret(null);
            $user->saveAppAuthenticationRecoveryCodes(null);

            foreach ($this->memberships->for($user)->pluck('workspace_id') as $workspaceId) {
                $this->audit->execute($workspaceId, AuditAction::MultiFactorReset, 'user', (string) $user->id);
            }
        });
    }
}
