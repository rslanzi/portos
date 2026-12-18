<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Listeners;

use App\Domain\Tickets\Events\AgentReplied;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Domain\Notifications\Actions\QueueNotificationAction;

final readonly class NotifyRequesterOfReply implements ShouldQueue
{
    public function __construct(
        private QueueNotificationAction $queue,
    ) {}

    public function handle(AgentReplied $event): void
    {
        $this->queue->forRequester("agent_replied:{$event->messageId}", $event->ticketId);
    }
}
