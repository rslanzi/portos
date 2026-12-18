<?php

declare(strict_types=1);

namespace App\Domain\Applications\Actions;

use App\Domain\Applications\Models\Installation;

final readonly class RevokeApiCredentialAction
{
    /** Expires the credential instead of deleting it, so its history stays available. */
    public function execute(string $installationId, int $credentialId): void
    {
        $credential = Installation::query()->findOrFail($installationId)->tokens()->findOrFail($credentialId);

        $credential->forceFill(['expires_at' => now()->subSecond()])->save();
    }
}
