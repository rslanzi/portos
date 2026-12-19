<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use App\Domain\Applications\Models\Application;

it('renders every back office page for a seeded administrator', function (): void {
    $this->seed(DatabaseSeeder::class);
    $admin = User::query()->where('email', 'admin@alfa.example.test')->sole();
    $application = Application::query()->whereRelation('workspace', 'slug', 'demo-alfa')->firstOrFail();

    foreach (['/admin', '/admin/tickets', '/admin/customers', '/admin/applications', '/admin/applications/create', "/admin/applications/{$application->id}/edit", '/admin/operators', '/admin/departments', '/admin/settings'] as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }
});
