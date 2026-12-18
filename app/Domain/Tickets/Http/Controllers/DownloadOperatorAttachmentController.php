<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use App\Domain\Tickets\Models\Attachment;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DownloadOperatorAttachmentController
{
    public function __invoke(string $attachment): StreamedResponse
    {
        $file = Attachment::query()->with('message.ticket')->findOrFail($attachment);
        $ticket = $file->message?->ticket;

        abort_if($ticket === null || Gate::denies('view', $ticket) || ! $file->isDownloadable(), 404, 'Not found.');

        return Storage::disk('local')->download($file->storage_key, $file->filename, ['X-Content-Type-Options' => 'nosniff']);
    }
}
