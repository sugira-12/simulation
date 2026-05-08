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
        Schema::create('ussd_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone')->index();
            $table->string('session_code')->unique();
            $table->string('status')->default('active')->index();
            $table->json('input_path')->nullable();
            $table->string('selected_service')->nullable()->index();
            $table->string('language', 5)->default('en')->index();
            $table->string('district')->nullable()->index();
            $table->json('ai_context')->nullable();
            $table->dateTime('started_at')->useCurrent();
            $table->dateTime('last_activity_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ussd_sessions');
    }
};
