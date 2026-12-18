<?php

declare(strict_types=1);

use App\Models\User;
use Tests\Support\Operators;
use Illuminate\Support\Facades\DB;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use App\Domain\Workspaces\Database\Factories\WorkspaceFactory;

beforeEach(function (): void {
    $this->operator = Operators::in(WorkspaceFactory::new()->createOne()->id);
});

it('forces operators to set up a second factor where required', function (): void {
    config(['support.mfa_required' => true]);

    $this->actingAs($this->operator)->get('/admin')->assertRedirectContains('multi-factor-authentication');
    $this->get(route('tickets.attachments.download', ['attachment' => 'x']))->assertForbidden();
});

it('lets an enrolled operator in and stores the secret encrypted', function (): void {
    config(['support.mfa_required' => true]);
    $secret = AppAuthentication::make()->generateSecret();
    $this->operator->saveAppAuthenticationSecret($secret);
    $this->operator->saveAppAuthenticationRecoveryCodes(['codice']);

    $this->actingAs($this->operator->refresh())->get('/admin')->assertOk();

    $stored = DB::table('users')->where('id', $this->operator->id)->first();
    expect($stored->app_authentication_secret)->not->toContain($secret)
        ->and($stored->app_authentication_recovery_codes)->not->toContain('codice')
        ->and($this->operator->getAppAuthenticationRecoveryCodes())->toBe(['codice'])
        ->and($this->operator->toArray())->not->toHaveKeys(['app_authentication_secret', 'app_authentication_recovery_codes']);
});

it('can be reset for an operator who lost the device', function (): void {
    $this->operator->saveAppAuthenticationSecret('SECRET');

    $this->artisan('support:reset-mfa', ['email' => $this->operator->email])->assertSuccessful();
    $this->artisan('support:reset-mfa', ['email' => 'nessuno@example.test'])->assertFailed();

    expect(User::query()->findOrFail($this->operator->id)->getAppAuthenticationSecret())->toBeNull();
});
