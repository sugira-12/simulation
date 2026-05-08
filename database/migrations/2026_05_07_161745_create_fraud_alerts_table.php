<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fraud_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone')->index();
            $table->string('alert_type')->default('suspicious_activity')->index();
            $table->string('severity')->default('medium')->index();
            $table->unsignedSmallInteger('score')->default(0);
            $table->text('reason');
            $table->json('metadata')->nullable();
            $table->timestamp('account_locked_at')->nullable();
            $table->string('status')->default('open')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fraud_alerts');
    }
};
