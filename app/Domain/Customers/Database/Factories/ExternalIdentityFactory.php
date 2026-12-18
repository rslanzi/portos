<?php

declare(strict_types=1);

namespace App\Domain\Customers\Database\Factories;

use Override;
use App\Domain\Customers\Models\ExternalIdentity;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExternalIdentity> */
final class ExternalIdentityFactory extends Factory
{
    #[Override]
    protected $model = ExternalIdentity::class;

    public function definition(): array
    {
        return [
            'customer_account_id' => CustomerAccountFactory::new(),
            'external_user_id' => fake()->unique()->uuid(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
        ];
    }
}
