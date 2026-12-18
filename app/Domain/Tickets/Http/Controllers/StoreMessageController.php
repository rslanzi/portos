<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Controllers;

use Illuminate\Http\JsonResponse;
use App\Domain\Tickets\Queries\PublicMessages;
use App\Domain\Tickets\Queries\CustomerTickets;
use App\Domain\Tickets\Actions\RunIdempotentlyAction;
use App\Domain\Tickets\Http\Resources\MessageResource;
use App\Domain\Tickets\Actions\PostCustomerMessageAction;
use App\Domain\Tickets\Http\Requests\StoreMessageRequest;

final class StoreMessageController
{
    public function __invoke(
        string $ticketId,
        StoreMessageRequest $request,
        CustomerTickets $tickets,
        RunIdempotentlyAction $once,
        PostCustomerMessageAction $post,
        PublicMessages $messages,
    ): JsonResponse {
        $ticket = $tickets->for($request->requester())->findOrFail($ticketId);
        $id = $once->execute(
            $request->idempotency("tickets.{$ticket->id}.reply"),
            fn (): string => $post->execute($request->toData($ticket->id))->id,
        );

        return new MessageResource($messages->of($ticket->id)->findOrFail($id))->response()->setStatusCode(201);
    }
}
