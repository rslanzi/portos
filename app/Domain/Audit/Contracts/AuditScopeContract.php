<?php

declare(strict_types=1);

namespace App\Domain\Audit\Contracts;

use App\Models\User;

/** What Audit needs to know about memberships. Implemented by Workspaces. */
interface AuditScopeContract
{
    /**
     * @pre  none.
     *
     * @post Returns the ids of the active workspaces the user administers, and no others; empty when none. Changes nothing.
     *
     * @return list<string>
     */
    public function workspaceIdsVisibleTo(User $user): array;
}
