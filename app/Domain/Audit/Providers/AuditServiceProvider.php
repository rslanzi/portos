<?php

declare(strict_types=1);

namespace App\Domain\Audit\Providers;

use Illuminate\Support\ServiceProvider;
use App\Domain\Audit\Contracts\AuditScopeContract;
use App\Domain\Workspaces\Queries\AdministeredAuditScope;

final class AuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AuditScopeContract::class, AdministeredAuditScope::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
    }
}
