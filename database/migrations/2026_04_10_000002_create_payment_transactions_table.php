<?php

use Coverterror\PaymentOS\Enums\TransactionStatus;
use Coverterror\PaymentOS\Enums\TransactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('paymentos.table_names.transactions', 'payment_transactions'), function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained(config('paymentos.table_names.payments', 'payments'))->cascadeOnDelete();
            $table->string('type')->default(TransactionType::IntentCreated->value);
            $table->string('status')->default(TransactionStatus::Pending->value);
            $table->unsignedBigInteger('amount')->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('provider');
            $table->string('provider_transaction_id')->nullable()->index();
            $table->string('provider_event_id')->nullable()->index();
            $table->json('raw_request')->nullable();
            $table->json('raw_response')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['payment_id', 'type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('paymentos.table_names.transactions', 'payment_transactions'));
    }
};
