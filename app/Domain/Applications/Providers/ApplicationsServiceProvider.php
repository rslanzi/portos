<?php

declare(strict_types=1);

namespace App\Domain\Applications\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use App\Domain\Applications\Models\Installation;

final class ApplicationsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        // Named "support" so it applies after authentication, with the installation known.
        RateLimiter::for('support', function (Request $request): array {
            // Laravel runs throttling right after authentication, before ResolveInstallationScope.
            $principal = $request->user();
            $installation = $principal instanceof Installation ? $principal->id : (string) $request->ip();

            return [
                Limit::perMinute(600)->by("installation:{$installation}"),
                Limit::perMinute(120)->by("user:{$installation}:{$request->header('X-Support-User-Id')}"),
            ];
        });
    }
}
