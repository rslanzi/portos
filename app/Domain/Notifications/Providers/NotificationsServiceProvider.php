<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use App\Domain\Tickets\Events\AgentReplied;
use App\Domain\Tickets\Events\TicketOpened;
use App\Domain\Tickets\Events\TicketAssigned;
use App\Domain\Tickets\Events\CustomerReplied;
use App\Domain\Notifications\Listeners\NotifyAssignee;
use App\Domain\Notifications\Listeners\NotifyRequesterOfReply;
use App\Domain\Notifications\Listeners\NotifyAgentsOfNewTicket;
use App\Domain\Notifications\Listeners\NotifyAgentsOfCustomerReply;

final class NotificationsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        Event::listen(TicketOpened::class, NotifyAgentsOfNewTicket::class);
        Event::listen(CustomerReplied::class, NotifyAgentsOfCustomerReply::class);
        Event::listen(TicketAssigned::class, NotifyAssignee::class);
        Event::listen(AgentReplied::class, NotifyRequesterOfReply::class);
    }
}
