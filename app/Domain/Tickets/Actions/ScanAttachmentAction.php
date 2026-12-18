<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Illuminate\Support\Facades\Log;
use App\Domain\Audit\Enums\AuditAction;
use Illuminate\Support\Facades\Storage;
use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Models\Attachment;
use App\Domain\Audit\Actions\RecordAuditAction;
use App\Domain\Tickets\Contracts\AttachmentScannerContract;
use App\Domain\Tickets\Exceptions\ScannerUnavailableException;

final readonly class ScanAttachmentAction
{
    public function __construct(
        private AttachmentScannerContract $scanner,
        private RecordAuditAction $audit,
    ) {}

    /** Without a verdict the file stays pending, to be scanned again. */
    public function execute(string $attachmentId): void
    {
        $attachment = Attachment::query()->with('message.ticket')->find($attachmentId);
        $disk = Storage::disk('local');

        if ($attachment?->scan_status !== ScanStatus::Pending || ! $disk->exists($attachment->storage_key)) {
            return;
        }

        $stream = $disk->readStream($attachment->storage_key);

        try {
            $verdict = $this->scanner->scan($stream);
        } catch (ScannerUnavailableException $scannerUnavailableException) {
            Log::warning('Attachment not scanned', ['attachment_id' => $attachment->id, 'reason' => $scannerUnavailableException->getMessage()]);

            return;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $attachment->scan_status = $verdict;
        $attachment->save();

        if ($verdict === ScanStatus::Infected) {
            $disk->delete($attachment->storage_key);
            $this->audit->execute($attachment->message?->ticket->workspace_id, AuditAction::InfectedFileRemoved, 'attachment', $attachment->id);
        }
    }
}
