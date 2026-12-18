<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_drafts', function (Blueprint $table) {
            $table->id();
            $table->uuid('draft_key')->unique();
            $table->string('status', 20)->default('in_progress');
            $table->unsignedTinyInteger('reached_step')->default(1);
            $table->boolean('send_failed')->default(false);
            $table->json('answers')->nullable();

            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('country_code', 10)->nullable();
            $table->string('company_name')->nullable();

            $table->unsignedBigInteger('contact_submission_id')->nullable();
            $table->string('flow_id', 64)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('locale', 10)->nullable();

            $table->timestamp('step_2_at')->nullable();
            $table->timestamp('step_3_at')->nullable();
            $table->timestamp('send_attempted_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('followed_up_at')->nullable();
            $table->unsignedBigInteger('followed_up_by')->nullable();
            $table->timestamps();

            $table->index(['status', 'last_activity_at']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_drafts');
    }
};
