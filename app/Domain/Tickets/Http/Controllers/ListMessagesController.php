<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use App\Domain\Tickets\Queries\PublicMessages;
use App\Domain\Tickets\Queries\CustomerTickets;
use App\Domain\Tickets\Http\Resources\MessageResource;
use App\Domain\Tickets\Http\Requests\ListMessagesRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ListMessagesController
{
    public function __invoke(string $ticketId, ListMessagesRequest $request, CustomerTickets $tickets, PublicMessages $messages): AnonymousResourceCollection
    {
        $ticket = $tickets->for($request->requester())->findOrFail($ticketId);

        return MessageResource::collection($messages->of($ticket->id)->paginate($request->integer('per_page', 25))->withQueryString());
    }
}
