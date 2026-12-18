<?php

declare(strict_types=1);

namespace App\Domain\Customers\Database\Factories;

use Override;
use App\Domain\Customers\Models\CustomerAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Domain\Applications\Database\Factories\InstallationFactory;

/** @extends Factory<CustomerAccount> */
final class CustomerAccountFactory extends Factory
{
    #[Override]
    protected $model = CustomerAccount::class;

    public function definition(): array
    {
        return [
            'installation_id' => InstallationFactory::new(),
            'external_tenant_id' => null,
            'account_key' => fn (array $attributes): string => CustomerAccount::keyFor($attributes['external_tenant_id']),
            'name' => fake()->company(),
        ];
    }
}
