<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Listeners;

use App\Domain\Tickets\Models\Ticket;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Domain\Tickets\Events\CustomerReplied;
use App\Domain\Applications\Queries\OperatorsOfApplication;
use App\Domain\Notifications\Actions\QueueNotificationAction;

final readonly class NotifyAgentsOfCustomerReply implements ShouldQueue
{
    public function __construct(
        private OperatorsOfApplication $operators,
        private QueueNotificationAction $queue,
    ) {}

    public function handle(CustomerReplied $event): void
    {
        $ticket = Ticket::query()->with('application')->findOrFail($event->ticketId);
        $recipients = $ticket->assignee_id === null ? $this->operators->ids($ticket->application) : [$ticket->assignee_id];

        foreach ($recipients as $agentId) {
            $this->queue->forAgent("customer_replied:{$event->messageId}", $ticket->id, $agentId);
        }
    }
}
