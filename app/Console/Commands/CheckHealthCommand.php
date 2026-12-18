<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Models\Attachment;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Attributes\Description;
use App\Domain\Notifications\Enums\DeliveryStatus;
use App\Domain\Notifications\Models\NotificationDelivery;

/** For the monitoring system: counts only, no data of anyone. */
#[Description('Fail when queues, emails or attachment scans are stuck')]
#[Signature('support:health')]
final class CheckHealthCommand extends Command
{
    private const int MAX_WAITING_MINUTES = 15;

    public function handle(): int
    {
        $limit = now()->subMinutes(self::MAX_WAITING_MINUTES);
        $problems = array_filter([
            'failed_jobs' => DB::table('failed_jobs')->count(),
            'late_jobs' => DB::table('jobs')->where('available_at', '<=', $limit->getTimestamp())->count(),
            'failed_emails' => NotificationDelivery::query()->where('status', DeliveryStatus::Failed)->where('updated_at', '>=', now()->subDay())->count(),
            'unscanned_attachments' => Attachment::query()->where('scan_status', ScanStatus::Pending)->where('created_at', '<=', $limit)->count(),
        ]);

        if ($problems === []) {
            $this->info('Healthy.');

            return self::SUCCESS;
        }

        Log::critical('Support Desk health check failed', $problems);

        foreach ($problems as $check => $count) {
            $this->error("{$check}: {$count}");
        }

        return self::FAILURE;
    }
}
