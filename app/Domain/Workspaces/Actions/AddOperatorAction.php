<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Workspaces\Models\WorkspaceMember;
use App\Domain\Workspaces\Exceptions\PasswordRequiredException;

final readonly class AddOperatorAction
{
    public function __construct(private RecordAuditAction $audit) {}

    /** An existing account is only linked to the workspace: its name and password stay as they are. */
    public function execute(string $workspaceId, string $name, string $email, ?string $password, WorkspaceRole $role): WorkspaceMember
    {
        return DB::transaction(function () use ($workspaceId, $name, $email, $password, $role): WorkspaceMember {
            $user = User::query()->where('email', $email)->first() ?? $this->createUser($name, $email, $password);

            $member = WorkspaceMember::query()->where('workspace_id', $workspaceId)->where('user_id', $user->id)->first();

            if ($member === null) {
                $member = new WorkspaceMember;
                $member->workspace_id = $workspaceId;
                $member->user_id = $user->id;
                $member->role = $role;
                $member->save();
                $this->audit->execute($workspaceId, AuditAction::OperatorAdded, 'user', (string) $user->id, ['role' => $role->value]);
            }

            return $member;
        });
    }

    private function createUser(string $name, string $email, ?string $password): User
    {
        if ($password === null || $password === '') {
            throw PasswordRequiredException::make();
        }

        $user = new User;
        $user->name = $name;
        $user->email = $email;
        $user->password = $password;
        $user->save();

        return $user;
    }
}
