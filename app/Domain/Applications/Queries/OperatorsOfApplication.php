<?php

declare(strict_types=1);

namespace App\Domain\Applications\Queries;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use App\Domain\Applications\Models\Application;

/** The operators who can work on a product: the inverse of AccessibleApplications. */
final readonly class OperatorsOfApplication
{
    public function __construct(private AccessibleApplications $applications) {}

    /** @return list<int> */
    public function ids(Application $application): array
    {
        return array_values(User::query()
            ->whereIn('id', fn ($members) => $members->select('user_id')->from('workspace_users')->where('workspace_id', $application->workspace_id))
            ->get()
            ->filter(fn (User $user): bool => $this->applications->for($user)->whereKey($application->id)->exists())
            ->map(fn (User $user): int => $user->id)
            ->all());
    }

    /** @return Builder<User> */
    public function for(Application $application): Builder
    {
        return User::query()->whereKey($this->ids($application))->orderBy('name');
    }
}
