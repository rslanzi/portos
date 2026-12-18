<?php

declare(strict_types=1);

namespace App\Domain\Applications\Policies;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use App\Domain\Applications\Models\Installation;

/** Installations hold credentials: whoever cannot manage the application cannot see them. */
final class InstallationPolicy
{
    public function view(User $user, Installation $installation): bool
    {
        return $this->update($user, $installation);
    }

    public function update(User $user, Installation $installation): bool
    {
        return Gate::forUser($user)->allows('update', $installation->application()->firstOrFail());
    }
}
