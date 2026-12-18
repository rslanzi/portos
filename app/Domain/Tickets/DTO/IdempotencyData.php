<?php

declare(strict_types=1);

namespace App\Domain\Tickets\DTO;

final readonly class IdempotencyData
{
    public function __construct(
        public string $installationId,
        public string $identityId,
        public string $operation,
        public string $key,
        public string $requestHash,
    ) {}
}
