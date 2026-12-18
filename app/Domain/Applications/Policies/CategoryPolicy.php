<?php

declare(strict_types=1);

namespace App\Domain\Applications\Policies;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use App\Domain\Applications\Models\Category;
use App\Domain\Workspaces\Queries\AdministeredWorkspaces;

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

    /** Listed inside a product, which is authorized on its own. */
    public function viewAny(User $user): bool
    {
        return app(AdministeredWorkspaces::class)->for($user)->exists();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function delete(): bool
    {
        return false;
    }
}
