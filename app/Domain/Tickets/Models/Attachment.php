<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Models;

use Override;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use App\Domain\Tickets\Enums\ScanStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string|null $message_id
 * @property string|null $identity_id
 * @property string $storage_key
 * @property string $filename
 * @property string $mime
 * @property int $size
 * @property ScanStatus $scan_status
 * @property CarbonImmutable|null $expires_at
 * @property-read TicketMessage|null $message
 */
final class Attachment extends Model
{
    use HasUlids;

    #[Override]
    protected $attributes = ['scan_status' => 'pending'];

    /** @return BelongsTo<TicketMessage, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(TicketMessage::class, 'message_id');
    }

    /** Infected files never leave; unscanned ones only where configuration allows it. */
    public function isDownloadable(): bool
    {
        return $this->scan_status === ScanStatus::Clean
            || ($this->scan_status === ScanStatus::Pending && config()->boolean('support.attachments.allow_unscanned'));
    }

    protected function casts(): array
    {
        return ['scan_status' => ScanStatus::class, 'size' => 'integer', 'expires_at' => 'datetime'];
    }
}
