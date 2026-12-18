<?php

declare(strict_types=1);

namespace App\Domain\Audit\Actions;

use App\Models\User;
use Illuminate\Contracts\Auth\Factory;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditEntry;

/** Called by every module, inside its own transaction. */
final readonly class RecordAuditAction
{
    public function __construct(private Factory $auth) {}

    /**
     * The actor is the signed in operator, if any.
     *
     * @param  array<string, string>|null  $metadata  identifiers and enum values only
     */
    public function execute(?string $workspaceId, AuditAction $action, string $subjectType, string $subjectId, ?array $metadata = null): void
    {
        $user = $this->auth->guard('web')->user();

        $entry = new AuditEntry;
        $entry->workspace_id = $workspaceId;
        $entry->actor_id = $user instanceof User ? $user->id : null;
        $entry->action = $action;
        $entry->subject_type = $subjectType;
        $entry->subject_id = $subjectId;
        $entry->metadata = $metadata;
        $entry->occurred_at = now();
        $entry->save();
    }
}
