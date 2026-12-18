<?php

declare(strict_types=1);

namespace App\Domain\Audit\Models;

use Override;
use Carbon\CarbonImmutable;
use App\Domain\Audit\Enums\AuditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use App\Domain\Audit\Exceptions\AuditIsImmutableException;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;

/**
 * Append only. Holds identifiers and enum values, never names, addresses or content.
 *
 * @property string $id
 * @property string|null $workspace_id
 * @property int|null $actor_id
 * @property AuditAction $action
 * @property string $subject_type
 * @property string $subject_id
 * @property array<string, string>|null $metadata
 * @property CarbonImmutable $occurred_at
 */
#[WithoutTimestamps]
final class AuditEntry extends Model
{
    use HasUlids;

    #[Override]
    protected static function booted(): void
    {
        self::updating(fn (): never => throw new AuditIsImmutableException('Audit entries cannot be changed.'));
        self::deleting(fn (): never => throw new AuditIsImmutableException('Audit entries cannot be deleted.'));
    }

    protected function casts(): array
    {
        return ['action' => AuditAction::class, 'metadata' => 'array', 'occurred_at' => 'datetime'];
    }
}
