<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Enums\TicketEventType;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;

/**
 * @property string $ticket_id
 * @property CarbonImmutable $occurred_at
 * @property TicketEventType $event_type
 * @property AuthorKind $actor_kind
 * @property string|null $actor_id
 * @property array<string, string>|null $metadata
 */
#[WithoutTimestamps]
final class TicketEvent extends Model
{
    protected function casts(): array
    {
        return ['event_type' => TicketEventType::class, 'actor_kind' => AuthorKind::class, 'metadata' => 'array', 'occurred_at' => 'datetime'];
    }
}
