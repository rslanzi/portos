<?php

declare(strict_types=1);

namespace App\Domain\Applications\Models;

use Override;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use App\Domain\Workspaces\Models\Workspace;
use App\Domain\Workspaces\Models\Department;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property string $id
 * @property string $workspace_id
 * @property string $name
 * @property string $slug
 * @property bool $active
 * @property array<string, mixed>|null $config
 * @property-read Workspace $workspace
 */
final class Application extends Model
{
    use HasUlids;

    #[Override]
    protected $attributes = ['active' => true];

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsToMany<Department, $this> */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'application_departments');
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'application_users');
    }

    /** @return HasMany<Installation, $this> */
    public function installations(): HasMany
    {
        return $this->hasMany(Installation::class);
    }

    /** @return HasMany<Category, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'config' => 'array'];
    }
}
