<?php

declare(strict_types=1);

namespace App\Domain\Customers\Models;

use Override;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $customer_account_id
 * @property string $external_user_id
 * @property string $name
 * @property string|null $email
 * @property bool $active
 * @property-read CustomerAccount $account
 */
#[Fillable(['customer_account_id', 'external_user_id', 'name', 'email'])]
final class ExternalIdentity extends Model
{
    use HasUlids;

    #[Override]
    protected $attributes = ['active' => true];

    /** @return BelongsTo<CustomerAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class, 'customer_account_id');
    }

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
