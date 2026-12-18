<?php

declare(strict_types=1);

namespace App\Domain\Applications\Models;

use Override;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $application_id
 * @property string $workspace_id
 * @property string $key
 * @property string $label
 * @property string|null $default_department_id
 * @property bool $active
 * @property int $sort_order
 * @property-read Application $application
 */
final class Category extends Model
{
    use HasUlids;

    #[Override]
    protected $attributes = ['active' => true, 'sort_order' => 0];

    /** @return BelongsTo<Application, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'sort_order' => 'integer'];
    }
}
