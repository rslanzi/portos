<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $workspace_id
 * @property int $user_id
 * @property WorkspaceRole $role
 * @property-read Workspace $workspace
 * @property-read User $user
 */
#[Table(name: 'workspace_users')]
final class WorkspaceMember extends Model
{
    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['role' => WorkspaceRole::class];
    }
}
