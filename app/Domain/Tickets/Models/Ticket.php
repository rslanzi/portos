<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Models;

use Override;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use App\Domain\Tickets\Enums\TicketState;
use App\Domain\Tickets\Enums\TicketImpact;
use App\Domain\Applications\Models\Category;
use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Workspaces\Models\Department;
use App\Domain\Tickets\Enums\TicketVisibility;
use App\Domain\Applications\Models\Application;
use App\Domain\Applications\Models\Installation;
use App\Domain\Customers\Models\CustomerAccount;
use App\Domain\Customers\Models\ExternalIdentity;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $workspace_id
 * @property string $application_id
 * @property string $installation_id
 * @property string $customer_account_id
 * @property string $requester_id
 * @property string $category_id
 * @property string|null $department_id
 * @property int|null $assignee_id
 * @property string $reference
 * @property string $subject
 * @property TicketState $state
 * @property TicketImpact|null $impact
 * @property TicketPriority $priority
 * @property TicketVisibility $visibility
 * @property array<string, string>|null $diagnostic_context
 * @property CarbonImmutable|null $first_response_at
 * @property CarbonImmutable|null $resolved_at
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable $last_activity_at
 * @property CarbonImmutable $created_at
 * @property-read Category $category
 * @property-read Application $application
 * @property-read CustomerAccount $account
 * @property-read ExternalIdentity $requester
 * @property-read User|null $assignee
 * @property-read Department|null $department
 * @property-read Installation $installation
 */
final class Ticket extends Model
{
    use HasUlids;

    #[Override]
    protected $attributes = ['state' => 'new', 'priority' => 'normal', 'visibility' => 'private'];

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<TicketMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }

    /** @return BelongsTo<Application, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /** @return BelongsTo<Installation, $this> */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    /** @return BelongsTo<CustomerAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class, 'customer_account_id');
    }

    /** @return BelongsTo<ExternalIdentity, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(ExternalIdentity::class, 'requester_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return HasMany<TicketEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class);
    }

    protected function casts(): array
    {
        return [
            'state' => TicketState::class,
            'priority' => TicketPriority::class,
            'impact' => TicketImpact::class,
            'visibility' => TicketVisibility::class,
            'diagnostic_context' => 'array',
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }
}
