<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use Illuminate\Http\JsonResponse;
use App\Domain\Tickets\Queries\CustomerTickets;
use App\Domain\Tickets\Actions\CreateTicketAction;
use App\Domain\Tickets\Actions\RunIdempotentlyAction;
use App\Domain\Tickets\Http\Resources\TicketResource;
use App\Domain\Tickets\Http\Requests\StoreTicketRequest;

final class StoreTicketController
{
    public function __invoke(
        StoreTicketRequest $request,
        RunIdempotentlyAction $once,
        CreateTicketAction $createTicket,
        CustomerTickets $tickets,
    ): JsonResponse {
        $id = $once->execute($request->idempotency('tickets.create'), fn (): string => $createTicket->execute($request->toData())->id);

        return new TicketResource($tickets->for($request->requester())->findOrFail($id))->response()->setStatusCode(201);
    }
}
