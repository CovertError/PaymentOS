<?php

use Coverterror\PaymentOS\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('paymentos.table_names.payments', 'payments'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('reference')->unique();
            $table->string('merchant_reference')->nullable()->index();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3);
            $table->string('status')->default(PaymentStatus::Pending->value)->index();
            $table->string('provider')->index();
            $table->string('provider_payment_id')->nullable()->index();
            $table->string('provider_reference')->nullable()->index();
            $table->string('customer_name')->nullable();
            $table->string('customer_email')->nullable();
            $table->string('customer_phone')->nullable();
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->json('options')->nullable();
            $table->text('redirect_url')->nullable();
            $table->text('return_url')->nullable();
            $table->text('callback_url')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('authorized_at')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->nullableMorphs('billable');
            $table->nullableMorphs('payable');
            $table->nullableMorphs('created_by');
            $table->timestamps();

            $table->index(['provider', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('paymentos.table_names.payments', 'payments'));
    }
};
