<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use App\Domain\Tickets\Queries\CustomerTickets;
use App\Domain\Tickets\Http\Resources\TicketResource;
use App\Domain\Tickets\Http\Requests\ListTicketsRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ListTicketsController
{
    public function __invoke(ListTicketsRequest $request, CustomerTickets $tickets): AnonymousResourceCollection
    {
        return TicketResource::collection($tickets
            ->search($request->requester(), $request->state(), $request->string('q')->toString() ?: null)
            ->paginate($request->integer('per_page', 25))
            ->withQueryString());
    }
}
