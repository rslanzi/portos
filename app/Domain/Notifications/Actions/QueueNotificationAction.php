<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Actions;

use App\Domain\Notifications\Enums\RecipientType;
use App\Domain\Notifications\Enums\DeliveryStatus;
use App\Domain\Notifications\Jobs\SendDeliveryJob;
use App\Domain\Notifications\Models\NotificationDelivery;

/** The unique index makes a repeated event a no-op. */
final readonly class QueueNotificationAction
{
    public function forAgent(string $eventKey, string $ticketId, int $agentId): void
    {
        $this->execute($eventKey, $ticketId, RecipientType::Agent, (string) $agentId);
    }

    public function forRequester(string $eventKey, string $ticketId): void
    {
        $this->execute($eventKey, $ticketId, RecipientType::Requester, 'requester');
    }

    public function execute(string $eventKey, string $ticketId, RecipientType $type, string $recipientId): void
    {
        $delivery = NotificationDelivery::query()->createOrFirst(
            ['event_key' => $eventKey, 'recipient_type' => $type, 'recipient_id' => $recipientId],
            ['ticket_id' => $ticketId, 'status' => DeliveryStatus::Pending],
        );

        if ($delivery->wasRecentlyCreated) {
            dispatch(new SendDeliveryJob($delivery->id))->afterCommit();
        }
    }
}
