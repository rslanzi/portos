<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Jobs;

use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use App\Domain\Tickets\Actions\ScanAttachmentAction;

#[UniqueFor(600)]
final class ScanAttachmentJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function __construct(public string $attachmentId) {}

    public function uniqueId(): string
    {
        return $this->attachmentId;
    }

    public function handle(ScanAttachmentAction $scan): void
    {
        $scan->execute($this->attachmentId);
    }
}
