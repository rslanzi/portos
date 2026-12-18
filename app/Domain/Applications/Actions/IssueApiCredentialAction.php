<?php

declare(strict_types=1);

namespace App\Domain\Applications\Actions;

use Laravel\Sanctum\NewAccessToken;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Applications\Models\Installation;
use App\Domain\Applications\Enums\CredentialScope;
use App\Domain\Applications\DTO\IssueApiCredentialData;
use App\Domain\Applications\Exceptions\MissingCredentialScopeException;

final readonly class IssueApiCredentialAction
{
    public function __construct(private RecordAuditAction $audit) {}

    /** The plain text token exists only in the returned object: show it once, never store or log it. */
    public function execute(IssueApiCredentialData $data): NewAccessToken
    {
        if ($data->scopes === []) {
            throw MissingCredentialScopeException::make();
        }

        $installation = Installation::query()->with('application')->findOrFail($data->installationId);
        $token = $installation->createToken(
            $data->name,
            array_map(fn (CredentialScope $scope): string => $scope->value, $data->scopes),
            $data->expiresAt,
        );
        $this->audit->execute($installation->application->workspace_id, AuditAction::CredentialIssued, 'installation', $installation->id);

        return $token;
    }
}
