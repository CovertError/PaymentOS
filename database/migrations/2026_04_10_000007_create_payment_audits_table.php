<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('paymentos.table_names.payment_audits', 'payment_audits'), function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained(config('paymentos.table_names.payments', 'payments'))->cascadeOnDelete();
            $table->string('action')->index();
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->nullableMorphs('actor');
            $table->json('context')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('paymentos.table_names.payment_audits', 'payment_audits'));
    }
};
