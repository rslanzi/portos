<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Providers;

use Illuminate\Support\ServiceProvider;

final class WorkspacesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
    }
}
