<?php

declare(strict_types=1);

namespace App\Domain\Audit\Queries;

use App\Models\User;
use App\Domain\Audit\Models\AuditEntry;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Audit\Contracts\AuditScopeContract;

final readonly class VisibleAuditEntries
{
    public function __construct(private AuditScopeContract $scope) {}

    /** @return Builder<AuditEntry> */
    public function for(User $user): Builder
    {
        return AuditEntry::query()->whereIn('workspace_id', $this->scope->workspaceIdsVisibleTo($user));
    }
}
