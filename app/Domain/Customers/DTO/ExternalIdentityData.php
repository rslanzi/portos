<?php

declare(strict_types=1);

namespace App\Domain\Customers\DTO;

/** Built from the context sent by the SaaS backend; the installation comes from the credential. */
final readonly class ExternalIdentityData
{
    public function __construct(
        public string $installationId,
        public string $externalUserId,
        public string $name,
        public ?string $email = null,
        public ?string $externalTenantId = null,
        public ?string $tenantName = null,
    ) {}
}
