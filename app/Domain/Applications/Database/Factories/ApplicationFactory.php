<?php

declare(strict_types=1);

namespace App\Domain\Applications\Database\Factories;

use Override;
use App\Domain\Applications\Models\Application;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Domain\Workspaces\Database\Factories\WorkspaceFactory;

/** @extends Factory<Application> */
final class ApplicationFactory extends Factory
{
    #[Override]
    protected $model = Application::class;

    public function definition(): array
    {
        return [
            'workspace_id' => WorkspaceFactory::new(),
            'name' => fake()->words(2, true),
            'slug' => fake()->unique()->slug(),
        ];
    }
}
