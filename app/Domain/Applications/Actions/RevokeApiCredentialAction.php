<?php

declare(strict_types=1);

namespace App\Domain\Applications\Actions;

use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Applications\Models\Installation;

final readonly class RevokeApiCredentialAction
{
    public function __construct(private RecordAuditAction $audit) {}

    /** Expires the credential instead of deleting it, so its history stays available. */
    public function execute(string $installationId, int $credentialId): void
    {
        $installation = Installation::query()->with('application')->findOrFail($installationId);
        $credential = $installation->tokens()->findOrFail($credentialId);

        $credential->forceFill(['expires_at' => now()->subSecond()])->save();
        $this->audit->execute($installation->application->workspace_id, AuditAction::CredentialRevoked, 'installation', $installation->id);
    }
}
