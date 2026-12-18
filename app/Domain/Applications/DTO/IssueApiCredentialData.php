<?php

declare(strict_types=1);

namespace App\Domain\Applications\DTO;

use Carbon\CarbonInterface;
use App\Domain\Applications\Enums\CredentialScope;

final readonly class IssueApiCredentialData
{
    /** @param list<CredentialScope> $scopes */
    public function __construct(
        public string $installationId,
        public string $name,
        public array $scopes,
        public ?CarbonInterface $expiresAt = null,
    ) {}
}
