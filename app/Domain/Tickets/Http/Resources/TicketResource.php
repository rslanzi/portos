<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Resources;

use Illuminate\Http\Request;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Customers\DTO\Requester;
use App\Domain\Tickets\Enums\TicketState;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Ticket */
final class TicketResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $requester = $request->attributes->get('requester');
        $isRequester = $requester instanceof Requester && $requester->identityId === $this->requester_id;

        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'subject' => $this->subject,
            'state' => $this->state->value,
            'priority' => $this->priority->value,
            'impact' => $this->impact?->value,
            'visibility' => $this->visibility->value,
            'category' => $this->category->key,
            'unread' => (bool) $this->resource->getAttribute('unread'),
            'can_reply' => $isRequester && $this->state->acceptsCustomerReply(),
            'can_reopen' => $isRequester && $this->state === TicketState::Resolved,
            'created_at' => $this->created_at->toIso8601String(),
            'last_activity_at' => $this->last_activity_at->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
        ];
    }
}
