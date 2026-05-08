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
        Schema::create('loan_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('purpose')->default('Emergency micro-loan');
            $table->decimal('monthly_income', 12, 2)->default(0);
            $table->unsignedInteger('dependents')->default(0);
            $table->string('employment_type')->default('informal');
            $table->unsignedSmallInteger('score')->default(0);
            $table->string('status')->default('pending')->index();
            $table->string('risk_band')->default('unknown')->index();
            $table->json('rules')->nullable();
            $table->text('recommendation')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_applications');
    }
};
