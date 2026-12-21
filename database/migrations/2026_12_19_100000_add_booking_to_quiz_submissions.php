<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The assessment's "book a call" button opens a pre-filled booking page. The token
     * identifies the quiz taker in that link; contact_submission_id is the enquiry their
     * booking created.
     */
    public function up(): void
    {
        Schema::table('quiz_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('quiz_submissions', 'booking_token')) {
                $table->string('booking_token', 64)->nullable()->unique();
            }
            if (! Schema::hasColumn('quiz_submissions', 'contact_submission_id')) {
                $table->unsignedBigInteger('contact_submission_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('quiz_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('quiz_submissions', 'booking_token')) {
                $table->dropUnique(['booking_token']);
                $table->dropColumn('booking_token');
            }
            if (Schema::hasColumn('quiz_submissions', 'contact_submission_id')) {
                $table->dropIndex(['contact_submission_id']);
                $table->dropColumn('contact_submission_id');
            }
        });
    }
};
