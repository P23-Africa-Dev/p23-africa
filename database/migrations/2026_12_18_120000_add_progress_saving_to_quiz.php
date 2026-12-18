<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Readiness assessment progress saving (like contact_drafts): each step is
 * saved as the visitor moves on, so an assessment that is never finished is
 * still kept. Finished assessments stay in quiz_submissions, which also gets
 * the visitor/session ids the Marketing Engine uses to link a lead to its visit.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('quiz_drafts')) {
            Schema::create('quiz_drafts', function (Blueprint $table) {
                $table->id();
                $table->uuid('draft_key')->unique();
                $table->string('status', 20)->default('in_progress');
                // 1 = business profile, 2..8 = categories 1..7 (the page's "step N of 8").
                $table->unsignedTinyInteger('reached_step')->default(1);
                $table->boolean('submit_failed')->default(false);
                $table->json('answers')->nullable();
                $table->boolean('cat5_na')->default(false);

                $table->string('full_name')->nullable();
                $table->string('email')->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('company_name')->nullable();

                $table->unsignedBigInteger('quiz_submission_id')->nullable();
                $table->string('visitor_id', 64)->nullable()->index();
                $table->string('visit_session_id', 64)->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('locale', 10)->nullable();

                $table->timestamp('submit_attempted_at')->nullable();
                $table->timestamp('last_activity_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('followed_up_at')->nullable();
                $table->unsignedBigInteger('followed_up_by')->nullable();
                $table->timestamps();

                $table->index(['status', 'last_activity_at']);
                $table->index('email');
            });
        }

        Schema::table('quiz_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('quiz_submissions', 'draft_key')) {
                $table->uuid('draft_key')->nullable()->index();
            }
            if (! Schema::hasColumn('quiz_submissions', 'visitor_id')) {
                $table->string('visitor_id', 64)->nullable()->index();
                $table->string('visit_session_id', 64)->nullable()->index();
            }
            if (! Schema::hasColumn('quiz_submissions', 'user_agent')) {
                $table->text('user_agent')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_drafts');

        Schema::table('quiz_submissions', function (Blueprint $table) {
            foreach (['draft_key', 'visitor_id', 'visit_session_id'] as $column) {
                if (Schema::hasColumn('quiz_submissions', $column)) {
                    $table->dropIndex([$column]);
                }
            }
        });
        Schema::table('quiz_submissions', function (Blueprint $table) {
            $table->dropColumn(array_values(array_filter(
                ['draft_key', 'visitor_id', 'visit_session_id', 'user_agent'],
                fn (string $column) => Schema::hasColumn('quiz_submissions', $column)
            )));
        });
    }
};
