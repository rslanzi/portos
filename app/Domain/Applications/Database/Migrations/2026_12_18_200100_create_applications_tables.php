<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->boolean('active')->default(true);
            $table->json('config')->nullable();
            $table->timestamps();
            $table->unique(['workspace_id', 'slug']);
            $table->unique(['id', 'workspace_id']);
        });

        Schema::create('installations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('application_id')->constrained()->cascadeOnDelete();
            $table->string('external_key')->collation('utf8mb4_0900_bin');
            $table->string('environment');
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['application_id', 'external_key']);
        });

        Schema::create('application_departments', function (Blueprint $table): void {
            $table->ulid('application_id');
            $table->ulid('department_id');
            $table->ulid('workspace_id');
            $table->primary(['application_id', 'department_id']);
            $table->foreign(['application_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('applications')->cascadeOnDelete();
            $table->foreign(['department_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('departments')->cascadeOnDelete();
        });

        Schema::create('application_users', function (Blueprint $table): void {
            $table->ulid('application_id');
            $table->foreignId('user_id');
            $table->ulid('workspace_id');
            $table->primary(['application_id', 'user_id']);
            $table->foreign(['application_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('applications')->cascadeOnDelete();
            $table->foreign(['workspace_id', 'user_id'])->references(['workspace_id', 'user_id'])->on('workspace_users')->cascadeOnDelete();
        });

        Schema::create('categories', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('application_id');
            $table->ulid('workspace_id');
            $table->string('key');
            $table->string('label');
            $table->ulid('default_department_id')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['application_id', 'key']);
            $table->foreign(['application_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('applications')->cascadeOnDelete();
            $table->foreign(['default_department_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('departments')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
        Schema::dropIfExists('application_users');
        Schema::dropIfExists('application_departments');
        Schema::dropIfExists('installations');
        Schema::dropIfExists('applications');
    }
};
