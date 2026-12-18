<?php

declare(strict_types=1);

namespace App\Domain\Applications\Actions;

use Laravel\Sanctum\NewAccessToken;
use App\Domain\Applications\Models\Installation;
use App\Domain\Applications\Enums\CredentialScope;
use App\Domain\Applications\DTO\IssueApiCredentialData;
use App\Domain\Applications\Exceptions\MissingCredentialScopeException;

final readonly class IssueApiCredentialAction
{
    /** The plain text token exists only in the returned object: show it once, never store or log it. */
    public function execute(IssueApiCredentialData $data): NewAccessToken
    {
        if ($data->scopes === []) {
            throw MissingCredentialScopeException::make();
        }

        return Installation::query()->findOrFail($data->installationId)->createToken(
            $data->name,
            array_map(fn (CredentialScope $scope): string => $scope->value, $data->scopes),
            $data->expiresAt,
        );
    }
}
