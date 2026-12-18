<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('email')->index();
            $table->string('phone', 50)->nullable();
            $table->string('company_name');
            $table->string('website', 2048)->nullable();
            $table->string('role')->nullable();
            $table->string('industry')->nullable();
            $table->json('target_markets')->nullable();
            $table->text('expansion_plans')->nullable();
            $table->json('answers');
            $table->boolean('cat5_na')->default(false);
            $table->unsignedSmallInteger('total_score');
            $table->unsignedSmallInteger('max_score');
            $table->unsignedTinyInteger('percentage');
            $table->string('tier_id', 32);
            $table->string('tier_name', 100);
            $table->string('biggest_risk_category')->nullable();
            $table->json('category_scores');
            $table->string('locale', 10)->default('en');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_submissions');
    }
};
