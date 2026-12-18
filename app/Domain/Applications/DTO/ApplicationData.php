<?php

declare(strict_types=1);

namespace App\Domain\Applications\DTO;

final readonly class ApplicationData
{
    /**
     * @param  list<string>  $departmentIds
     * @param  list<int>  $userIds
     */
    public function __construct(
        public string $workspaceId,
        public string $name,
        public string $slug,
        public bool $active = true,
        public bool $tenantSharing = false,
        public array $departmentIds = [],
        public array $userIds = [],
    ) {}
}
