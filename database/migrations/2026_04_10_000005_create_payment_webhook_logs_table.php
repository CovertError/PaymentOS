<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('paymentos.table_names.webhook_logs', 'payment_webhook_logs'), function (Blueprint $table): void {
            $table->id();
            $table->string('provider')->index();
            $table->string('event_name')->nullable()->index();
            $table->string('provider_event_id')->nullable()->index();
            $table->boolean('signature_valid')->default(false);
            $table->json('payload');
            $table->json('headers')->nullable();
            $table->boolean('processed')->default(false)->index();
            $table->timestamp('processed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained(config('paymentos.table_names.payments', 'payments'))->nullOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained(config('paymentos.table_names.transactions', 'payment_transactions'))->nullOnDelete();
            $table->timestamps();

            $table->index(['provider', 'processed', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('paymentos.table_names.webhook_logs', 'payment_webhook_logs'));
    }
};
