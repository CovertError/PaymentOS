<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('paymentos.table_names.idempotency_keys', 'payment_idempotency_keys'), function (Blueprint $table): void {
            $table->id();
            $table->string('action');
            $table->string('key');
            $table->string('request_fingerprint');
            $table->string('response_fingerprint')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['action', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('paymentos.table_names.idempotency_keys', 'payment_idempotency_keys'));
    }
};
