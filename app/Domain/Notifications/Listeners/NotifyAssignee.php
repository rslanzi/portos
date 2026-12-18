<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use App\Domain\Tickets\Events\TicketAssigned;
use App\Domain\Notifications\Actions\QueueNotificationAction;

final readonly class NotifyAssignee implements ShouldQueue
{
    public function __construct(
        private QueueNotificationAction $queue,
    ) {}

    public function handle(TicketAssigned $event): void
    {
        if ($event->assigneeId !== $event->actorId) {
            $this->queue->forAgent("assigned:{$event->occurrenceId}", $event->ticketId, $event->assigneeId);
        }
    }
}
