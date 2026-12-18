<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use App\Domain\Tickets\Queries\CustomerTickets;
use App\Domain\Tickets\Http\Requests\CustomerRequest;
use App\Domain\Tickets\Http\Resources\TicketResource;

final class ShowTicketController
{
    public function __invoke(string $ticketId, CustomerRequest $request, CustomerTickets $tickets): TicketResource
    {
        return new TicketResource($tickets->for($request->requester())->findOrFail($ticketId));
    }
}
