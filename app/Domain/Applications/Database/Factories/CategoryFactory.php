<?php

declare(strict_types=1);

namespace App\Domain\Applications\Database\Factories;

use Override;
use App\Domain\Applications\Models\Category;
use App\Domain\Applications\Models\Application;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Category> */
final class CategoryFactory extends Factory
{
    #[Override]
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'application_id' => ApplicationFactory::new(),
            'workspace_id' => fn (array $attributes): string => Application::query()->whereKey($attributes['application_id'])->firstOrFail()->workspace_id,
            'key' => fake()->unique()->slug(2),
            'label' => fake()->words(2, true),
        ];
    }

    public function forApplication(Application $application): self
    {
        return $this->state(['application_id' => $application->id, 'workspace_id' => $application->workspace_id]);
    }
}
