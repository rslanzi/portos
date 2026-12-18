<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Models;

use Carbon\CarbonImmutable;
use App\Domain\Tickets\Models\Ticket;
use Illuminate\Database\Eloquent\Model;
use App\Domain\Notifications\Enums\RecipientType;
use App\Domain\Notifications\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One email owed to one person for one event. It stores ids, never addresses or content.
 *
 * @property string $id
 * @property string $event_key
 * @property RecipientType $recipient_type
 * @property string $recipient_id
 * @property string $ticket_id
 * @property DeliveryStatus $status
 * @property CarbonImmutable|null $sent_at
 * @property-read Ticket $ticket
 */
#[Fillable(['event_key', 'recipient_type', 'recipient_id', 'ticket_id', 'status'])]
final class NotificationDelivery extends Model
{
    use HasUlids;

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    protected function casts(): array
    {
        return ['recipient_type' => RecipientType::class, 'status' => DeliveryStatus::class, 'sent_at' => 'datetime'];
    }
}
