<?php

declare(strict_types=1);

namespace App\Domain\Applications\Queries;

use Illuminate\Database\Eloquent\Builder;
use App\Domain\Applications\Models\Category;

final readonly class ApplicationCategories
{
    /** @return Builder<Category> */
    public function activeOf(string $applicationId): Builder
    {
        return Category::query()->where('application_id', $applicationId)->where('active', true);
    }
}
