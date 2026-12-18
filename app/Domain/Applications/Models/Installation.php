<?php

declare(strict_types=1);

namespace App\Domain\Applications\Models;

use Override;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Domain\Applications\Enums\InstallationEnvironment;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;

/**
 * The API principal: a credential authenticates one installation, never a person.
 *
 * @property string $id
 * @property string $application_id
 * @property string $external_key
 * @property InstallationEnvironment $environment
 * @property bool $active
 * @property-read Application $application
 */
final class Installation extends Model implements AuthenticatableContract
{
    use Authenticatable;
    use HasApiTokens;
    use HasUlids;

    #[Override]
    protected $attributes = ['active' => true];

    /** @return BelongsTo<Application, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    protected function casts(): array
    {
        return ['environment' => InstallationEnvironment::class, 'active' => 'boolean'];
    }
}
