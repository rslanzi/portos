<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use Illuminate\Http\Response;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Queries\CustomerTickets;
use App\Domain\Tickets\Actions\MarkTicketReadAction;
use App\Domain\Tickets\Http\Requests\CustomerRequest;

final class MarkTicketReadController
{
    public function __invoke(string $ticketId, CustomerRequest $request, CustomerTickets $tickets, MarkTicketReadAction $markRead): Response
    {
        $ticket = $tickets->for($request->requester())->findOrFail($ticketId);
        $markRead->execute($ticket->id, AuthorKind::Customer, $request->requester()->identityId);

        return response()->noContent();
    }
}
