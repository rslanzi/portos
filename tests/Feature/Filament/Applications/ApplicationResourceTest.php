<?php

declare(strict_types=1);

use Livewire\Livewire;
use Tests\Support\Operators;
use Filament\Actions\Testing\TestAction;
use App\Domain\Applications\Models\Category;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Applications\Models\Application;
use App\Domain\Applications\Enums\CredentialScope;
use App\Domain\Applications\Actions\SaveCategoryAction;
use App\Domain\Applications\Actions\SaveApplicationAction;
use App\Domain\Applications\Enums\InstallationEnvironment;
use App\Domain\Applications\Actions\SaveInstallationAction;
use App\Filament\Resources\Applications\ApplicationResource;
use App\Domain\Workspaces\Database\Factories\WorkspaceFactory;
use App\Filament\Resources\Applications\Pages\EditApplication;
use App\Domain\Workspaces\Database\Factories\DepartmentFactory;
use App\Filament\Resources\Applications\Pages\ListApplications;
use App\Filament\Resources\Applications\Pages\CreateApplication;
use App\Domain\Applications\Database\Factories\ApplicationFactory;
use App\Domain\Applications\Database\Factories\InstallationFactory;
use App\Filament\Resources\Applications\RelationManagers\CategoriesRelationManager;
use App\Filament\Resources\Applications\RelationManagers\InstallationsRelationManager;

mutates(SaveApplicationAction::class, SaveCategoryAction::class, SaveInstallationAction::class);

beforeEach(function (): void {
    $this->workspace = WorkspaceFactory::new()->createOne();
    $this->admin = Operators::in($this->workspace->id);
    $this->actingAs($this->admin);
    $this->application = ApplicationFactory::new()->for($this->workspace)->createOne();
    $this->foreign = ApplicationFactory::new()->createOne();
    $this->manager = fn (string $class) => Livewire::test($class, ['ownerRecord' => $this->application, 'pageClass' => EditApplication::class]);
});

it('lists only the products of the own workspace and hides configuration from agents', function (): void {
    Livewire::test(ListApplications::class)->assertCanSeeTableRecords([$this->application])->assertCanNotSeeTableRecords([$this->foreign]);
    $this->get(ApplicationResource::getUrl('edit', ['record' => $this->foreign]))->assertNotFound();

    $this->actingAs(Operators::in($this->workspace->id, WorkspaceRole::Agent));
    $this->get(ApplicationResource::getUrl('index'))->assertForbidden();
});

it('creates a product with default categories, departments and operators', function (): void {
    $department = DepartmentFactory::new()->for($this->workspace)->createOne();

    Livewire::test(CreateApplication::class)
        ->fillForm(['workspace_id' => $this->workspace->id, 'name' => 'Newcomer', 'slug' => 'newcomer', 'tenant_sharing' => true, 'department_ids' => [$department->id], 'user_ids' => [$this->admin->id]])
        ->call('create')->assertHasNoFormErrors();

    $application = Application::query()->where('slug', 'newcomer')->sole();
    expect($application->config)->toBe(['tenant_sharing' => true])
        ->and($application->departments()->count())->toBe(1)
        ->and($application->users()->count())->toBe(1)
        ->and(Category::query()->where('application_id', $application->id)->count())->toBe(7);
});

it('writes the default categories in the language of the installation', function (string $locale, string $label): void {
    app()->setLocale($locale);

    Livewire::test(CreateApplication::class)
        ->fillForm(['workspace_id' => $this->workspace->id, 'name' => 'New', 'slug' => 'new'])
        ->call('create')->assertHasNoFormErrors();

    expect(Category::query()->where('key', 'technical_support')->sole()->label)->toBe($label);
})->with([['en', 'Technical support'], ['it', 'Assistenza tecnica']]);

it('rejects another workspace and a duplicate slug', function (): void {
    Livewire::test(CreateApplication::class)
        ->fillForm(['workspace_id' => $this->foreign->workspace_id, 'name' => 'X', 'slug' => 'x'])
        ->call('create')->assertHasFormErrors(['workspace_id']);
    Livewire::test(CreateApplication::class)
        ->fillForm(['workspace_id' => $this->workspace->id, 'name' => 'X', 'slug' => $this->application->slug])
        ->call('create')->assertHasFormErrors(['slug']);
});

it('edits a product', function (): void {
    Livewire::test(EditApplication::class, ['record' => $this->application->id])
        ->fillForm(['name' => 'Rinominato', 'active' => false])->call('save')->assertHasNoFormErrors();

    expect($this->application->refresh()->name)->toBe('Rinominato')->and($this->application->active)->toBeFalse();
});

it('manages installations and their credentials', function (): void {
    ($this->manager)(InstallationsRelationManager::class)
        ->callAction(TestAction::make('create')->table(), ['external_key' => 'prod-1', 'environment' => InstallationEnvironment::Production->value])
        ->assertHasNoActionErrors();
    $installation = $this->application->installations()->sole();

    ($this->manager)(InstallationsRelationManager::class)
        ->callAction(TestAction::make('issueCredential')->table($installation), ['name' => 'backend', 'scopes' => [CredentialScope::TicketsRead->value]])
        ->assertHasNoActionErrors()->assertNotified();
    $credential = $installation->tokens()->sole();
    expect($credential->abilities)->toBe(['tickets:read']);

    ($this->manager)(InstallationsRelationManager::class)
        ->callAction(TestAction::make('revokeCredential')->table($installation), ['credential_id' => $credential->getKey()])
        ->assertHasNoActionErrors();
    expect($credential->refresh()->expires_at?->isPast())->toBeTrue();
});

it('does not revoke a credential of another installation', function (): void {
    $installation = InstallationFactory::new()->for($this->application)->createOne();
    $foreign = InstallationFactory::new()->for($this->foreign)->createOne()->createToken('x', ['tickets:read'])->accessToken;

    ($this->manager)(InstallationsRelationManager::class)
        ->callAction(TestAction::make('revokeCredential')->table($installation), ['credential_id' => $foreign->getKey()])
        ->assertHasActionErrors(['credential_id']);
});

it('manages categories of the product', function (): void {
    $department = DepartmentFactory::new()->for($this->workspace)->createOne();
    $this->application->departments()->attach($department, ['workspace_id' => $this->workspace->id]);

    ($this->manager)(CategoriesRelationManager::class)
        ->callAction(TestAction::make('create')->table(), ['key' => 'custom', 'label' => 'Personalizzata', 'default_department_id' => $department->id])
        ->assertHasNoActionErrors();
    $category = Category::query()->where('key', 'custom')->sole();
    ($this->manager)(CategoriesRelationManager::class)
        ->callAction(TestAction::make('edit')->table($category), ['label' => 'Altra', 'active' => false])
        ->assertHasNoActionErrors();

    expect($category->refresh()->label)->toBe('Altra')->and($category->active)->toBeFalse()
        ->and($category->default_department_id)->toBe($department->id);
    ($this->manager)(CategoriesRelationManager::class)
        ->callAction(TestAction::make('create')->table(), ['key' => 'custom', 'label' => 'Doppia'])
        ->assertHasActionErrors(['key']);
});
