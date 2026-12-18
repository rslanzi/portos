<?php

declare(strict_types=1);

namespace App\Domain\Customers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Domain\Shared\DTO\InstallationScope;
use App\Domain\Customers\DTO\ExternalIdentityData;
use App\Domain\Customers\Http\Middleware\ReadsExternalContext;

final class SyncIdentityRequest extends FormRequest
{
    use ReadsExternalContext;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'tenant_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function toData(): ExternalIdentityData
    {
        $scope = $this->attributes->get('installationScope');
        abort_unless($scope instanceof InstallationScope, 500);

        return new ExternalIdentityData(
            $scope->installationId,
            $this->userId($this),
            $this->string('name')->toString(),
            $this->filled('email') ? $this->string('email')->toString() : null,
            $this->externalId($this, 'X-Support-Tenant-Id'),
            $this->filled('tenant_name') ? $this->string('tenant_name')->toString() : null,
        );
    }
}
