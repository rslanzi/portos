<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Workspaces\Models\WorkspaceMember;

final readonly class ChangeOperatorRoleAction
{
    /** Two administrators acting on each other deadlock: the retry reads what the winner left. */
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(
        private EnsureAdminRemainsAction $ensureAdminRemains,
        private RecordAuditAction $audit,
    ) {}

    public function execute(int $memberId, WorkspaceRole $role): void
    {
        DB::transaction(function () use ($memberId, $role): void {
            $member = WorkspaceMember::query()->lockForUpdate()->findOrFail($memberId);

            if ($role !== WorkspaceRole::Admin) {
                $this->ensureAdminRemains->execute($member);
            }

            $member->role = $role;
            $member->save();

            $this->audit->execute($member->workspace_id, AuditAction::OperatorRoleChanged, 'user', (string) $member->user_id, ['role' => $role->value]);
        }, self::DEADLOCK_ATTEMPTS);
    }
}
