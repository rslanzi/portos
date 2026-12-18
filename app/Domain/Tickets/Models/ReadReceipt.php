<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;

/**
 * @property string $ticket_id
 * @property string|null $last_read_message_id
 */
#[Table(name: 'ticket_read_receipts')]
#[WithoutTimestamps]
final class ReadReceipt extends Model
{
    protected function casts(): array
    {
        return ['last_read_at' => 'datetime'];
    }
}
