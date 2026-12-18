<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Database\Factories;

use Override;
use App\Domain\Workspaces\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Department> */
final class DepartmentFactory extends Factory
{
    #[Override]
    protected $model = Department::class;

    public function definition(): array
    {
        return [
            'workspace_id' => WorkspaceFactory::new(),
            'name' => fake()->unique()->words(2, true),
        ];
    }
}
