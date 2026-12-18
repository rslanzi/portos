<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Str;
use App\Domain\Applications\Models\Category;
use App\Domain\Applications\Models\Installation;
use App\Domain\Customers\Models\ExternalIdentity;
use App\Domain\Applications\Enums\CredentialScope;
use App\Domain\Customers\DTO\ExternalIdentityData;
use App\Domain\Applications\DTO\IssueApiCredentialData;
use App\Domain\Applications\Actions\IssueApiCredentialAction;
use App\Domain\Applications\Database\Factories\CategoryFactory;
use App\Domain\Customers\Actions\ResolveExternalIdentityAction;
use App\Domain\Applications\Database\Factories\InstallationFactory;

/** A SaaS backend talking to the Hub: one installation, its credential and a category. */
final readonly class SaasClient
{
    private function __construct(
        public Installation $installation,
        public Category $category,
        public string $token,
    ) {}

    /** @param list<CredentialScope>|null $scopes */
    public static function create(?array $scopes = null, ?Installation $installation = null): self
    {
        $installation ??= InstallationFactory::new()->createOne();
        $application = $installation->application()->firstOrFail();
        $category = Category::query()->where('application_id', $application->id)->first()
            ?? CategoryFactory::new()->forApplication($application)->createOne(['key' => 'bug_report']);
        $token = app(IssueApiCredentialAction::class)->execute(
            new IssueApiCredentialData($installation->id, 'test', $scopes ?? CredentialScope::cases()),
        );

        return new self($installation, $category, $token->plainTextToken);
    }

    public function identity(string $userId, ?string $tenantId = null): ExternalIdentity
    {
        return app(ResolveExternalIdentityAction::class)->execute(
            new ExternalIdentityData($this->installation->id, $userId, "User {$userId}", null, $tenantId),
        );
    }

    /** @return array<string, string> */
    public function headers(string $userId = '1', ?string $tenantId = null, bool $tenantView = false): array
    {
        return array_filter([
            'Authorization' => "Bearer {$this->token}",
            'X-Support-User-Id' => $userId,
            'X-Support-Tenant-Id' => $tenantId,
            'X-Support-Tenant-View' => $tenantView ? '1' : null,
            'Idempotency-Key' => (string) Str::uuid(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function ticketPayload(array $overrides = []): array
    {
        return [
            'category' => $this->category->key,
            'subject' => 'Errore esportazione PDF',
            'message' => 'La esportazione non termina.',
            ...$overrides,
        ];
    }
}
