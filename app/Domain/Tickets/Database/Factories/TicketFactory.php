<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Database\Factories;

use Override;
use Illuminate\Support\Str;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Applications\Models\Category;
use App\Domain\Customers\Models\ExternalIdentity;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ticket> */
final class TicketFactory extends Factory
{
    #[Override]
    protected $model = Ticket::class;

    /** The owner columns come from forRequester(): a ticket is only coherent for one identity and category. */
    public function definition(): array
    {
        return [
            'reference' => 'SD-' . Str::upper(Str::random(8)),
            'subject' => fake()->sentence(3),
            'last_activity_at' => now(),
        ];
    }

    public function forRequester(ExternalIdentity $identity, Category $category): self
    {
        return $this->state([
            'workspace_id' => $category->workspace_id,
            'application_id' => $category->application_id,
            'installation_id' => $identity->account()->firstOrFail()->installation_id,
            'customer_account_id' => $identity->customer_account_id,
            'requester_id' => $identity->id,
            'category_id' => $category->id,
        ]);
    }
}
