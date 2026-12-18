<?php

declare(strict_types=1);

use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\QueryException;
use App\Domain\Workspaces\Enums\WorkspaceRole;
use App\Domain\Applications\Policies\CategoryPolicy;
use App\Domain\Applications\Policies\ApplicationPolicy;
use App\Domain\Applications\Policies\InstallationPolicy;
use App\Domain\Applications\Queries\AccessibleApplications;
use App\Domain\Workspaces\Database\Factories\WorkspaceFactory;
use App\Domain\Applications\Database\Factories\CategoryFactory;
use App\Domain\Workspaces\Database\Factories\DepartmentFactory;
use App\Domain\Applications\Database\Factories\ApplicationFactory;
use App\Domain\Applications\Database\Factories\InstallationFactory;
use App\Domain\Workspaces\Database\Factories\WorkspaceMemberFactory;

mutates(AccessibleApplications::class, ApplicationPolicy::class, InstallationPolicy::class, CategoryPolicy::class);

beforeEach(function (): void {
    $this->workspace = WorkspaceFactory::new()->create();
    $this->user = UserFactory::new()->create();
    $this->assigned = ApplicationFactory::new()->for($this->workspace)->create();
    $this->viaDepartment = ApplicationFactory::new()->for($this->workspace)->create();
    $this->unrelated = ApplicationFactory::new()->for($this->workspace)->create();
    $this->foreign = ApplicationFactory::new()->create();
});

it('gives an agent only assigned and department applications', function (): void {
    WorkspaceMemberFactory::new()->for($this->user)->for($this->workspace)->create();
    $department = DepartmentFactory::new()->for($this->workspace)->create();
    $department->users()->attach($this->user, ['workspace_id' => $this->workspace->id]);
    $this->viaDepartment->departments()->attach($department, ['workspace_id' => $this->workspace->id]);
    $this->assigned->users()->attach($this->user, ['workspace_id' => $this->workspace->id]);

    $ids = app(AccessibleApplications::class)->for($this->user)->pluck('id');

    expect($ids->all())->toEqualCanonicalizing([$this->assigned->id, $this->viaDepartment->id]);
});

it('gives a workspace admin every application of that workspace only', function (): void {
    WorkspaceMemberFactory::new()->for($this->user)->for($this->workspace)->create(['role' => WorkspaceRole::Admin]);

    $ids = app(AccessibleApplications::class)->for($this->user)->pluck('id');

    expect($ids->all())->toEqualCanonicalizing([$this->assigned->id, $this->viaDepartment->id, $this->unrelated->id]);
});

it('removes application access together with the membership', function (): void {
    $member = WorkspaceMemberFactory::new()->for($this->user)->for($this->workspace)->create();
    $this->assigned->users()->attach($this->user, ['workspace_id' => $this->workspace->id]);

    $member->delete();

    $this->assertDatabaseCount('application_users', 0);
});

it('authorizes applications, installations and categories by role and workspace', function (): void {
    WorkspaceMemberFactory::new()->for($this->user)->for($this->workspace)->create();
    $this->assigned->users()->attach($this->user, ['workspace_id' => $this->workspace->id]);
    $category = CategoryFactory::new()->forApplication($this->assigned)->create();
    $installation = InstallationFactory::new()->for($this->assigned)->create();
    $gate = Gate::forUser($this->user);

    expect($gate->allows('view', $this->assigned))->toBeTrue()
        ->and($gate->allows('view', $category))->toBeTrue()
        ->and($gate->allows('view', $this->unrelated))->toBeFalse()
        ->and($gate->allows('view', $this->foreign))->toBeFalse()
        ->and($gate->allows('update', $this->assigned))->toBeFalse()
        ->and($gate->allows('update', $category))->toBeFalse()
        ->and($gate->allows('view', $installation))->toBeFalse();
});

it('lets an admin manage only installations of the own workspace', function (): void {
    WorkspaceMemberFactory::new()->for($this->user)->for($this->workspace)->create(['role' => WorkspaceRole::Admin]);
    $gate = Gate::forUser($this->user);

    expect($gate->allows('update', InstallationFactory::new()->for($this->assigned)->create()))->toBeTrue()
        ->and($gate->allows('update', InstallationFactory::new()->for($this->foreign)->create()))->toBeFalse();
});

it('rejects a department of another workspace at database level', function (): void {
    $foreignDepartment = DepartmentFactory::new()->create();

    $this->assigned->departments()->attach($foreignDepartment, ['workspace_id' => $this->workspace->id]);
})->throws(QueryException::class);
