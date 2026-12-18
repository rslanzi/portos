<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->json('settings')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('workspace_users', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->timestamps();
            $table->unique(['workspace_id', 'user_id']);
        });

        Schema::create('departments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['workspace_id', 'name']);
            $table->unique(['id', 'workspace_id']);
        });

        Schema::create('department_users', function (Blueprint $table): void {
            $table->ulid('department_id');
            $table->ulid('workspace_id');
            $table->foreignId('user_id');
            $table->primary(['department_id', 'user_id']);
            $table->foreign(['department_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('departments')->cascadeOnDelete();
            $table->foreign(['workspace_id', 'user_id'])->references(['workspace_id', 'user_id'])->on('workspace_users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_users');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('workspace_users');
        Schema::dropIfExists('workspaces');
    }
};
