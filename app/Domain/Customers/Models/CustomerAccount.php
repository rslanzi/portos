<?php

declare(strict_types=1);

namespace App\Domain\Customers\Models;

use Override;
use Illuminate\Database\Eloquent\Model;
use App\Domain\Applications\Models\Installation;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $installation_id
 * @property string|null $external_tenant_id
 * @property string $account_key
 * @property string $name
 * @property bool $active
 * @property-read Installation $installation
 */
#[Fillable(['installation_id', 'account_key', 'external_tenant_id', 'name'])]
final class CustomerAccount extends Model
{
    use HasUlids;

    /** Account of an installation without tenants. Tenant keys are prefixed, so they never collide with it. */
    private const string INSTALLATION_KEY = 'installation';

    #[Override]
    protected $attributes = ['active' => true];

    public static function keyFor(?string $externalTenantId): string
    {
        return $externalTenantId === null ? self::INSTALLATION_KEY : "tenant:{$externalTenantId}";
    }

    /** An application without tenants has one technical account: its stored name means nothing to a reader. */
    public function displayName(): string
    {
        return $this->external_tenant_id === null ? (string) __('No tenant') : $this->name;
    }

    /** @return BelongsTo<Installation, $this> */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    /** @return HasMany<ExternalIdentity, $this> */
    public function identities(): HasMany
    {
        return $this->hasMany(ExternalIdentity::class);
    }

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
