<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Models\ReadReceipt;
use App\Domain\Tickets\Models\TicketMessage;
use App\Domain\Tickets\Enums\MessageVisibility;

final readonly class MarkTicketReadAction
{
    public function execute(string $ticketId, AuthorKind $readerKind, int|string $readerId): void
    {
        $lastMessageId = TicketMessage::query()->where('ticket_id', $ticketId)->where('visibility', MessageVisibility::Public)->max('id');

        ReadReceipt::query()->upsert(
            [['ticket_id' => $ticketId, 'reader_kind' => $readerKind->value, 'reader_id' => (string) $readerId, 'last_read_message_id' => $lastMessageId, 'last_read_at' => now()]],
            ['ticket_id', 'reader_kind', 'reader_id'],
            ['last_read_message_id', 'last_read_at'],
        );
    }
}
