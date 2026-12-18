<?php

declare(strict_types=1);

namespace App\Domain\Shared\DTO;

final readonly class InstallationScope
{
    public function __construct(
        public string $workspaceId,
        public string $applicationId,
        public string $installationId,
    ) {}
}
