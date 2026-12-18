<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Queries;

use App\Models\User;

final class OperatorNames
{
    /** @var array<int, string> */
    private array $names = [];

    public function of(int $userId): string
    {
        return $this->names[$userId] ??= (string) (User::query()->find($userId)->name ?? "#{$userId}");
    }
}
