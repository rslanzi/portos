<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Models;

use Override;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use App\Domain\Tickets\Enums\AuthorKind;
use Illuminate\Database\Eloquent\Collection;
use App\Domain\Tickets\Enums\MessageVisibility;
use App\Domain\Customers\Models\ExternalIdentity;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $ticket_id
 * @property AuthorKind $author_kind
 * @property string|null $author_identity_id
 * @property int|null $author_agent_id
 * @property MessageVisibility $visibility
 * @property string $body
 * @property CarbonImmutable $created_at
 * @property-read Ticket $ticket
 * @property-read ExternalIdentity|null $authorIdentity
 * @property-read User|null $authorAgent
 * @property-read Collection<int, Attachment> $attachments
 */
final class TicketMessage extends Model
{
    use HasUlids;

    #[Override]
    protected $attributes = ['visibility' => 'public'];

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<ExternalIdentity, $this> */
    public function authorIdentity(): BelongsTo
    {
        return $this->belongsTo(ExternalIdentity::class, 'author_identity_id');
    }

    /** @return BelongsTo<User, $this> */
    public function authorAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_agent_id');
    }

    /** @return HasMany<Attachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'message_id');
    }

    protected function casts(): array
    {
        return ['author_kind' => AuthorKind::class, 'visibility' => MessageVisibility::class];
    }
}
