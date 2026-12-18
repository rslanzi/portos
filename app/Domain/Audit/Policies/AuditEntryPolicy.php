<?php

declare(strict_types=1);

namespace App\Domain\Audit\Policies;

use App\Models\User;
use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Audit\Contracts\AuditScopeContract;

final readonly class AuditEntryPolicy
{
    public function __construct(private AuditScopeContract $scope) {}

    public function viewAny(User $user): bool
    {
        return $this->scope->workspaceIdsVisibleTo($user) !== [];
    }

    public function view(User $user, AuditEntry $entry): bool
    {
        return in_array($entry->workspace_id, $this->scope->workspaceIdsVisibleTo($user), true);
    }

    public function create(): bool
    {
        return false;
    }

    public function update(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }
}
