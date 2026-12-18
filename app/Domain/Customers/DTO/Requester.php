<?php

declare(strict_types=1);

namespace App\Domain\Customers\DTO;

/** The end user a request acts for, inside the scope of its installation. */
final readonly class Requester
{
    public function __construct(
        public string $identityId,
        public string $accountId,
        public string $installationId,
        public bool $hasTenant,
        public bool $tenantView = false,
    ) {}
}
