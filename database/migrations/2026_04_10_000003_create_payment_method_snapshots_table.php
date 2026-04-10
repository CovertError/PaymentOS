<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('paymentos.table_names.payment_method_snapshots', 'payment_method_snapshots'), function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained(config('paymentos.table_names.payments', 'payments'))->cascadeOnDelete();
            $table->string('provider_method_type')->nullable();
            $table->string('brand')->nullable();
            $table->string('last_four', 4)->nullable();
            $table->unsignedTinyInteger('expiry_month')->nullable();
            $table->unsignedSmallInteger('expiry_year')->nullable();
            $table->string('token_reference')->nullable();
            $table->string('fingerprint')->nullable();
            $table->timestamps();

            $table->unique('payment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('paymentos.table_names.payment_method_snapshots', 'payment_method_snapshots'));
    }
};
