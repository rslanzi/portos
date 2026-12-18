<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Queries;

use App\Models\User;
use App\Domain\Audit\Contracts\AuditScopeContract;

final readonly class AdministeredAuditScope implements AuditScopeContract
{
    public function __construct(private AdministeredWorkspaces $workspaces) {}

    public function workspaceIdsVisibleTo(User $user): array
    {
        return array_values($this->workspaces->for($user)->pluck('id')->all());
    }
}
