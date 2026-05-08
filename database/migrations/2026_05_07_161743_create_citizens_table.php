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
        Schema::create('citizens', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('national_id')->nullable()->unique();
            $table->string('district')->index();
            $table->string('sector')->nullable();
            $table->string('language', 5)->default('en')->index();
            $table->decimal('location_lat', 10, 7)->nullable();
            $table->decimal('location_lng', 10, 7)->nullable();
            $table->string('account_status')->default('active')->index();
            $table->string('risk_level')->default('low')->index();
            $table->decimal('monthly_income', 12, 2)->default(0);
            $table->unsignedInteger('dependents')->default(0);
            $table->boolean('has_bank_account')->default(false);
            $table->unsignedInteger('usage_count')->default(0);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('citizens');
    }
};
