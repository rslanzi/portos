<?php

declare(strict_types=1);

namespace App\Domain\Applications\Database\Factories;

use Override;
use App\Domain\Applications\Models\Installation;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Domain\Applications\Enums\InstallationEnvironment;

/** @extends Factory<Installation> */
final class InstallationFactory extends Factory
{
    #[Override]
    protected $model = Installation::class;

    public function definition(): array
    {
        return [
            'application_id' => ApplicationFactory::new(),
            'external_key' => fake()->unique()->uuid(),
            'environment' => InstallationEnvironment::Test,
        ];
    }
}
