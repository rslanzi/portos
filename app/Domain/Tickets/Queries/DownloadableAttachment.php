<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Queries;

use App\Domain\Customers\DTO\Requester;
use App\Domain\Tickets\Models\Attachment;
use App\Domain\Tickets\Enums\MessageVisibility;

/** Null unless the file sits on a public message of a ticket the requester sees and may be served. */
final readonly class DownloadableAttachment
{
    public function __construct(private CustomerTickets $tickets) {}

    public function find(Requester $requester, string $attachmentId): ?Attachment
    {
        $attachment = Attachment::query()
            ->whereKey($attachmentId)
            ->whereRelation('message', fn ($message) => $message
                ->where('visibility', MessageVisibility::Public)
                ->whereIn('ticket_id', $this->tickets->for($requester)->toBase()->select('tickets.id')))
            ->first();

        return $attachment?->isDownloadable() === true ? $attachment : null;
    }
}
