<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Jobs;

use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Models\Attachment;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;

/** Picks up what the scanner could not answer about. */
#[UniqueFor(600)]
final class ScanPendingAttachmentsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        foreach (Attachment::query()->where('scan_status', ScanStatus::Pending)->oldest()->limit(200)->pluck('id') as $id) {
            dispatch(new ScanAttachmentJob($id));
        }
    }
}
