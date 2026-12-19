<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Workspaces\Models\WorkspaceMember;

final readonly class RemoveOperatorAction
{
    /** Two administrators acting on each other deadlock: the retry reads what the winner left. */
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(
        private EnsureAdminRemainsAction $ensureAdminRemains,
        private RecordAuditAction $audit,
    ) {}

    /** Department and product access go with the membership; the account stays. */
    public function execute(int $memberId): void
    {
        DB::transaction(function () use ($memberId): void {
            $member = WorkspaceMember::query()->lockForUpdate()->findOrFail($memberId);
            $this->ensureAdminRemains->execute($member);
            $member->delete();
            $this->audit->execute($member->workspace_id, AuditAction::OperatorRemoved, 'user', (string) $member->user_id);
        }, self::DEADLOCK_ATTEMPTS);
    }
}
