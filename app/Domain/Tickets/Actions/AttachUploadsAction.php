<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use App\Domain\Tickets\Models\Attachment;
use App\Domain\Tickets\Models\TicketMessage;
use App\Domain\Tickets\Exceptions\InvalidUploadException;

final readonly class AttachUploadsAction
{
    /**
     * Binds the uploads of one identity to a message, each only once. Call inside the message transaction.
     *
     * @param  list<string>  $uploadIds
     */
    public function execute(TicketMessage $message, string $identityId, array $uploadIds): void
    {
        if ($uploadIds === []) {
            return;
        }

        $uploads = Attachment::query()
            ->whereKey($uploadIds)
            ->where('identity_id', $identityId)
            ->whereNull('message_id')
            ->where('expires_at', '>', now())
            ->lockForUpdate()
            ->get();

        if ($uploads->count() !== count($uploadIds)) {
            throw InvalidUploadException::make();
        }

        foreach ($uploads as $upload) {
            $upload->message_id = $message->id;
            $upload->expires_at = null;
            $upload->save();
        }
    }
}
