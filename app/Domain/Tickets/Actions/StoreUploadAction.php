<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use App\Domain\Tickets\Models\Attachment;
use App\Domain\Tickets\Jobs\ScanAttachmentJob;

final readonly class StoreUploadAction
{
    /** Type and size are validated by the caller. A null identity is an operator upload. */
    public function execute(?string $identityId, UploadedFile $file): Attachment
    {
        $attachment = new Attachment;
        $attachment->identity_id = $identityId;
        $attachment->storage_key = (string) $file->storeAs('attachments', (string) Str::ulid(), 'local');
        $attachment->filename = Str::limit(basename(str_replace('\\', '/', $file->getClientOriginalName())), 200, '');
        $attachment->mime = (string) $file->getMimeType();
        $attachment->size = (int) $file->getSize();
        $attachment->expires_at = now()->addHours(config()->integer('support.attachments.upload_ttl_hours'));
        $attachment->save();

        dispatch(new ScanAttachmentJob($attachment->id))->afterCommit();

        return $attachment->refresh();
    }
}
