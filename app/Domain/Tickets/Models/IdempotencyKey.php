<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;

/**
 * @property string $installation_id
 * @property string $identity_id
 * @property string $operation
 * @property string $key
 * @property string $request_hash
 * @property string|null $response_reference
 * @property CarbonImmutable $expires_at
 */
#[WithoutTimestamps]
final class IdempotencyKey extends Model
{
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
