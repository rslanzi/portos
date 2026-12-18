<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_sequences', function (Blueprint $table): void {
            $table->foreignUlid('workspace_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('last_number');
        });

        Schema::create('tickets', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('workspace_id');
            $table->ulid('application_id');
            $table->foreignUlid('installation_id')->constrained();
            $table->foreignUlid('customer_account_id')->constrained();
            $table->foreignUlid('requester_id')->constrained('external_identities');
            $table->foreignUlid('category_id')->constrained();
            $table->ulid('department_id')->nullable();
            $table->foreignId('assignee_id')->nullable()->constrained('users');
            $table->string('reference');
            $table->string('subject');
            $table->string('state');
            $table->string('impact')->nullable();
            $table->string('priority');
            $table->string('visibility');
            $table->json('diagnostic_context')->nullable();
            $table->dateTime('first_response_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->dateTime('last_activity_at');
            $table->timestamps();

            $table->foreign(['application_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('applications');
            $table->foreign(['department_id', 'workspace_id'])->references(['id', 'workspace_id'])->on('departments');
            $table->unique(['workspace_id', 'reference']);
            $table->index(['application_id', 'state', 'last_activity_at']);
            $table->index(['customer_account_id', 'requester_id', 'last_activity_at']);
            $table->index(['assignee_id', 'state']);
            $table->index(['state', 'last_activity_at']);
        });

        Schema::create('ticket_messages', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('ticket_id')->constrained();
            $table->string('author_kind');
            $table->foreignUlid('author_identity_id')->nullable()->constrained('external_identities');
            $table->foreignId('author_agent_id')->nullable()->constrained('users');
            $table->string('visibility');
            $table->text('body');
            $table->timestamps();
            $table->index(['ticket_id', 'created_at']);
        });

        DB::statement("ALTER TABLE ticket_messages ADD CONSTRAINT ticket_messages_one_author CHECK (
            (author_kind = 'customer' AND author_identity_id IS NOT NULL AND author_agent_id IS NULL)
            OR (author_kind = 'agent' AND author_agent_id IS NOT NULL AND author_identity_id IS NULL)
            OR (author_kind = 'system' AND author_agent_id IS NULL AND author_identity_id IS NULL)
        )");

        Schema::create('attachments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('message_id')->nullable()->constrained('ticket_messages');
            $table->foreignUlid('identity_id')->nullable()->constrained('external_identities');
            $table->string('storage_key')->unique();
            $table->string('filename');
            $table->string('mime');
            $table->unsignedBigInteger('size');
            $table->string('scan_status');
            $table->dateTime('expires_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('ticket_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('ticket_id')->constrained();
            $table->string('actor_kind');
            $table->string('actor_id')->nullable();
            $table->string('event_type');
            $table->json('metadata')->nullable();
            $table->dateTime('occurred_at');
        });

        Schema::create('ticket_read_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('ticket_id')->constrained();
            $table->string('reader_kind');
            $table->string('reader_id');
            $table->ulid('last_read_message_id')->nullable();
            $table->dateTime('last_read_at');
            $table->unique(['ticket_id', 'reader_kind', 'reader_id']);
        });

        Schema::create('idempotency_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('installation_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('identity_id')->constrained('external_identities')->cascadeOnDelete();
            $table->string('operation');
            $table->string('key')->collation('utf8mb4_0900_bin');
            $table->char('request_hash', 64);
            $table->string('response_reference')->nullable();
            $table->dateTime('expires_at')->index();
            $table->unique(['installation_id', 'identity_id', 'operation', 'key'], 'idempotency_keys_scope_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('ticket_read_receipts');
        Schema::dropIfExists('ticket_events');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('ticket_sequences');
    }
};
