<?php

declare(strict_types=1);

namespace App\Domain\Applications\Policies;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use App\Domain\Applications\Models\Category;

final class CategoryPolicy
{
    public function view(User $user, Category $category): bool
    {
        return Gate::forUser($user)->allows('view', $category->application()->firstOrFail());
    }

    public function update(User $user, Category $category): bool
    {
        return Gate::forUser($user)->allows('update', $category->application()->firstOrFail());
    }
}
