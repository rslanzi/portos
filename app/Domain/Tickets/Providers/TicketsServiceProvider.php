<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schedule;
use App\Domain\Tickets\Jobs\PurgeExpiredDataJob;
use App\Domain\Tickets\Jobs\CloseResolvedTicketsJob;

final class TicketsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function (): void {
            Schedule::job(new CloseResolvedTicketsJob)->hourly();
            Schedule::job(new PurgeExpiredDataJob)->hourly();
        });
    }
}
