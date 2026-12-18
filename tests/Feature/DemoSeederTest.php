<?php

declare(strict_types=1);

use Database\Seeders\DatabaseSeeder;

it('seeds two isolated demo workspaces', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('workspaces', 2);
    $this->assertDatabaseCount('applications', 4);
    $this->assertDatabaseCount('installations', 8);
    $this->assertDatabaseCount('categories', 28);
    $this->assertDatabaseCount('customer_accounts', 16);
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('refuses to seed demo credentials in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    app(DatabaseSeeder::class)->run();
})->throws(LogicException::class);
