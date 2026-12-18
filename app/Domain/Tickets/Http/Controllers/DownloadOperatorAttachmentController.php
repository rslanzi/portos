<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use App\Domain\Audit\Enums\AuditAction;
use Illuminate\Support\Facades\Storage;
use App\Domain\Tickets\Models\Attachment;
use App\Domain\Audit\Actions\RecordAuditAction;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DownloadOperatorAttachmentController
{
    public function __invoke(string $attachment, RecordAuditAction $audit): StreamedResponse
    {
        // The route is outside the panel, so the panel's own enrolment check does not cover it.
        abort_if(config()->boolean('support.mfa_required') && Auth::user()?->getAttribute('app_authentication_secret') === null, 403, 'Forbidden.');

        $file = Attachment::query()->with('message.ticket')->findOrFail($attachment);
        $ticket = $file->message?->ticket;

        abort_if($ticket === null || Gate::denies('view', $ticket) || ! $file->isDownloadable(), 404, 'Not found.');

        $audit->execute($ticket->workspace_id, AuditAction::AttachmentDownloaded, 'attachment', $file->id);

        return Storage::disk('local')->download($file->storage_key, $file->filename, ['X-Content-Type-Options' => 'nosniff']);
    }
}
