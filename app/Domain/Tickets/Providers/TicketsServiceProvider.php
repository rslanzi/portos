<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schedule;
use App\Domain\Tickets\Services\ClamAvScanner;
use App\Domain\Tickets\Jobs\PurgeExpiredDataJob;
use App\Domain\Tickets\Services\UnavailableScanner;
use App\Domain\Tickets\Jobs\CloseResolvedTicketsJob;
use App\Domain\Tickets\Jobs\ScanPendingAttachmentsJob;
use App\Domain\Tickets\Contracts\AttachmentScannerContract;

final class TicketsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AttachmentScannerContract::class, fn (): AttachmentScannerContract => config('support.scanner.driver') === 'clamav'
            ? ClamAvScanner::at(config()->string('support.scanner.host'), config()->integer('support.scanner.port'), config()->integer('support.scanner.timeout'))
            : new UnavailableScanner);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function (): void {
            Schedule::job(new CloseResolvedTicketsJob)->hourly();
            Schedule::job(new PurgeExpiredDataJob)->hourly();
            Schedule::job(new ScanPendingAttachmentsJob)->everyFiveMinutes();
        });
    }
}
