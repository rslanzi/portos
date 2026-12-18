<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Database\Factories;

use Override;
use Database\Factories\UserFactory;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Workspaces\Models\WorkspaceMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkspaceMember> */
final class WorkspaceMemberFactory extends Factory
{
    #[Override]
    protected $model = WorkspaceMember::class;

    public function definition(): array
    {
        return [
            'workspace_id' => WorkspaceFactory::new(),
            'user_id' => UserFactory::new(),
            'role' => WorkspaceRole::Agent,
        ];
    }
}
