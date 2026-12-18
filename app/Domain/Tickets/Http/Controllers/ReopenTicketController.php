<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use App\Domain\Tickets\Queries\CustomerTickets;
use App\Domain\Tickets\Actions\ReopenTicketAction;
use App\Domain\Tickets\Http\Requests\CustomerRequest;
use App\Domain\Tickets\Http\Resources\TicketResource;

final class ReopenTicketController
{
    public function __invoke(string $ticketId, CustomerRequest $request, CustomerTickets $tickets, ReopenTicketAction $reopen): TicketResource
    {
        $ticket = $tickets->for($request->requester())->findOrFail($ticketId);
        $reopen->execute($ticket->id, $request->requester()->identityId);

        return new TicketResource($tickets->for($request->requester())->findOrFail($ticket->id));
    }
}
