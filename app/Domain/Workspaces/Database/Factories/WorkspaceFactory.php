<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Database\Factories;

use Override;
use App\Domain\Workspaces\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Workspace> */
final class WorkspaceFactory extends Factory
{
    #[Override]
    protected $model = Workspace::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'slug' => fake()->unique()->slug(),
        ];
    }

    public function inactive(): self
    {
        return $this->state(['active' => false]);
    }
}
