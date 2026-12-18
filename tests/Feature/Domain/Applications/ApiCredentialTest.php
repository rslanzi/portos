<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Route;
use App\Domain\Applications\Enums\CredentialScope;
use App\Domain\Applications\DTO\IssueApiCredentialData;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Domain\Applications\Actions\IssueApiCredentialAction;
use App\Domain\Applications\Actions\RevokeApiCredentialAction;
use App\Domain\Applications\Database\Factories\InstallationFactory;
use App\Domain\Applications\Http\Middleware\ResolveInstallationScope;
use App\Domain\Applications\Exceptions\MissingCredentialScopeException;

mutates(IssueApiCredentialAction::class, RevokeApiCredentialAction::class, ResolveInstallationScope::class);

beforeEach(function (): void {
    Route::middleware(['api', 'auth:sanctum', ResolveInstallationScope::class])
        ->get('/api/_test/scope', fn (Request $request): array => (array) $request->attributes->get('installationScope'));

    $this->installation = InstallationFactory::new()->create();
    $this->issue = fn (array $scopes = [CredentialScope::TicketsRead], $expiresAt = null) => app(IssueApiCredentialAction::class)
        ->execute(new IssueApiCredentialData($this->installation->id, 'backend', $scopes, $expiresAt));
});

it('derives the scope from the credential, ignoring request parameters', function (): void {
    $token = ($this->issue)();

    $this->withToken($token->plainTextToken)
        ->getJson('/api/_test/scope?installationId=other')
        ->assertOk()
        ->assertExactJson([
            'workspaceId' => $this->installation->application->workspace_id,
            'applicationId' => $this->installation->application_id,
            'installationId' => $this->installation->id,
        ]);
});

it('issues a credential limited to the requested scopes and stores only its digest', function (): void {
    $token = ($this->issue)();

    expect($token->accessToken->can(CredentialScope::TicketsRead->value))->toBeTrue()
        ->and($token->accessToken->can(CredentialScope::TicketsWrite->value))->toBeFalse()
        ->and($token->plainTextToken)->not->toContain($token->accessToken->token);
});

it('refuses a credential without scopes', function (): void {
    ($this->issue)([]);
})->throws(MissingCredentialScopeException::class);

it('rejects a revoked credential', function (): void {
    $token = ($this->issue)();

    app(RevokeApiCredentialAction::class)->execute($this->installation->id, $token->accessToken->getKey());

    $this->withToken($token->plainTextToken)->getJson('/api/_test/scope')->assertUnauthorized();
});

it('does not revoke the credential of another installation', function (): void {
    $token = ($this->issue)();

    app(RevokeApiCredentialAction::class)->execute(InstallationFactory::new()->create()->id, $token->accessToken->getKey());
})->throws(ModelNotFoundException::class);

it('rejects an expired credential', function (): void {
    $token = ($this->issue)(expiresAt: now()->addHour());

    $this->travel(2)->hours();

    $this->withToken($token->plainTextToken)->getJson('/api/_test/scope')->assertUnauthorized();
});

it('rejects the credential when its installation, application or workspace is inactive', function (string $level): void {
    $token = ($this->issue)();
    $application = $this->installation->application;
    $model = ['installation' => $this->installation, 'application' => $application, 'workspace' => $application->workspace][$level];
    $model->forceFill(['active' => false])->save();

    $this->withToken($token->plainTextToken)->getJson('/api/_test/scope')->assertUnauthorized();
})->with(['installation', 'application', 'workspace']);

it('does not accept an operator session in place of a credential', function (): void {
    $this->actingAs(UserFactory::new()->create(), 'web')->getJson('/api/_test/scope')->assertUnauthorized();
});
