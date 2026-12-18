<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Listeners;

use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Events\TicketOpened;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Domain\Applications\Queries\OperatorsOfApplication;
use App\Domain\Notifications\Actions\QueueNotificationAction;

final readonly class NotifyAgentsOfNewTicket implements ShouldQueue
{
    public function __construct(
        private OperatorsOfApplication $operators,
        private QueueNotificationAction $queue,
    ) {}

    public function handle(TicketOpened $event): void
    {
        $ticket = Ticket::query()->with('application')->findOrFail($event->ticketId);

        foreach ($this->operators->ids($ticket->application) as $agentId) {
            $this->queue->forAgent("ticket_opened:{$ticket->id}", $ticket->id, $agentId);
        }
    }
}
