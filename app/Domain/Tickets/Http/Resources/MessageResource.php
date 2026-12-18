<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Resources;

use Illuminate\Http\Request;
use App\Domain\Tickets\Models\TicketMessage;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TicketMessage */
final class MessageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'author_kind' => $this->author_kind->value,
            'author_name' => $this->authorIdentity->name ?? $this->authorAgent->name ?? null,
            'body' => $this->body,
            'created_at' => $this->created_at->toIso8601String(),
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
        ];
    }
}
