<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Domain\Workspaces\Models\Workspace;
use App\Domain\Workspaces\Actions\CreateWorkspaceAction;

mutates(CreateWorkspaceAction::class);

it('creates the first workspace and administrator', function (): void {
    $this->artisan('support:create-workspace', ['name' => 'Acme', 'slug' => 'acme', 'email' => 'capo@example.test'])
        ->expectsQuestion('Administrator name', 'Capo')
        ->expectsQuestion('Password', 'Una-password-lunga-9')
        ->assertSuccessful();

    $user = User::query()->where('email', 'capo@example.test')->sole();
    expect(Workspace::query()->where('slug', 'acme')->exists())->toBeTrue()
        ->and(DB::table('workspace_users')->where('user_id', $user->id)->value('role'))->toBe('admin');
});

it('refuses a weak password or a used slug', function (string $slug, string $password): void {
    DB::table('workspaces')->insert(['id' => (string) Str::ulid(), 'name' => 'X', 'slug' => 'usato']);

    $this->artisan('support:create-workspace', ['name' => 'Acme', 'slug' => $slug, 'email' => 'capo@example.test'])
        ->expectsQuestion('Administrator name', 'Capo')
        ->expectsQuestion('Password', $password)
        ->assertFailed();

    expect(User::query()->count())->toBe(0);
})->with([['acme', 'corta'], ['usato', 'Una-password-lunga-9']]);

it('reports healthy, then fails when jobs have failed', function (): void {
    $this->artisan('support:health')->assertSuccessful();

    DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x']);

    $this->artisan('support:health')->assertFailed();
});
