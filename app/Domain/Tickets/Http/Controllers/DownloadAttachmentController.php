<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use App\Domain\Tickets\Models\Attachment;
use App\Domain\Tickets\Http\Requests\CustomerRequest;
use App\Domain\Tickets\Queries\DownloadableAttachment;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DownloadAttachmentController
{
    public function __invoke(string $attachmentId, CustomerRequest $request, DownloadableAttachment $attachments): StreamedResponse
    {
        $attachment = $attachments->find($request->requester(), $attachmentId);

        abort_if(! $attachment instanceof Attachment, 404, 'Not found.');

        return Storage::disk('local')->download($attachment->storage_key, $attachment->filename, ['X-Content-Type-Options' => 'nosniff']);
    }
}
