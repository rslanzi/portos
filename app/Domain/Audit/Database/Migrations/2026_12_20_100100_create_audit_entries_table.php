<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_entries', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // No foreign keys: entries outlive what they describe.
            $table->ulid('workspace_id')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 50);
            $table->string('subject_type', 50);
            $table->string('subject_id', 40);
            $table->json('metadata')->nullable();
            $table->dateTime('occurred_at');

            $table->index(['workspace_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_entries');
    }
};
