<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('event_key');
            $table->string('recipient_type', 20);
            $table->string('recipient_id', 40);
            $table->foreignUlid('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->index();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['event_key', 'recipient_type', 'recipient_id'], 'notification_deliveries_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};
