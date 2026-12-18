<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_accounts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('installation_id')->constrained()->cascadeOnDelete();
            // External ids are opaque: binary collation keeps 'a' and 'A' apart.
            $table->string('external_tenant_id')->nullable()->collation('utf8mb4_0900_bin');
            $table->string('account_key')->collation('utf8mb4_0900_bin');
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['installation_id', 'account_key']);
        });

        Schema::create('external_identities', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('customer_account_id')->constrained()->cascadeOnDelete();
            $table->string('external_user_id')->collation('utf8mb4_0900_bin');
            $table->string('name');
            $table->string('email')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['customer_account_id', 'external_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_identities');
        Schema::dropIfExists('customer_accounts');
    }
};
