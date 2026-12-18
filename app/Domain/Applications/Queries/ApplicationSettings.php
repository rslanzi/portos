<?php

declare(strict_types=1);

namespace App\Domain\Applications\Queries;

use App\Domain\Applications\Models\Application;

final readonly class ApplicationSettings
{
    public function allowsTenantSharing(string $applicationId): bool
    {
        return (Application::query()->findOrFail($applicationId)->config['tenant_sharing'] ?? false) === true;
    }
}
