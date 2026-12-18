<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Models;

use Override;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

/**
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property array<string, mixed>|null $settings
 * @property bool $active
 */
final class Workspace extends Model
{
    use HasUlids;

    #[Override]
    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['settings' => 'array', 'active' => 'boolean'];
    }
}
