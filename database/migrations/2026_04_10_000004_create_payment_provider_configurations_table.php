<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('paymentos.table_names.provider_configurations', 'payment_provider_configurations'), function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('driver')->index();
            $table->string('display_name');
            $table->boolean('is_active')->default(true)->index();
            $table->string('environment')->default('test');
            $table->text('config')->nullable();
            $table->unsignedInteger('priority')->default(100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('paymentos.table_names.provider_configurations', 'payment_provider_configurations'));
    }
};
