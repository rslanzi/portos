<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\User;
use Database\Factories\UserFactory;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Database\Factories\WorkspaceMemberFactory;

final class Operators
{
    public static function in(string $workspaceId, WorkspaceRole $role = WorkspaceRole::Admin): User
    {
        $user = UserFactory::new()->createOne();
        WorkspaceMemberFactory::new()->for($user)->createOne(['workspace_id' => $workspaceId, 'role' => $role]);

        return $user;
    }
}
