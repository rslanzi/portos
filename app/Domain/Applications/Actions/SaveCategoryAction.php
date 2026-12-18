<?php

declare(strict_types=1);

namespace App\Domain\Applications\Actions;

use App\Domain\Applications\Models\Category;
use App\Domain\Applications\Models\Application;

final readonly class SaveCategoryAction
{
    /** The key identifies the category in the API, so it is set only on creation. */
    public function execute(Application $application, ?Category $category, string $key, string $label, ?string $departmentId, bool $active, int $sortOrder): Category
    {
        if (! $category instanceof Category) {
            $category = new Category;
            $category->application_id = $application->id;
            $category->workspace_id = $application->workspace_id;
            $category->key = $key;
        }

        $category->label = $label;
        $category->default_department_id = $departmentId;
        $category->active = $active;
        $category->sort_order = $sortOrder;
        $category->save();

        return $category;
    }
}
