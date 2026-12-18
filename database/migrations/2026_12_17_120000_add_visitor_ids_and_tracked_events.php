<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * First-party visitor/session ids (random, no personal data) on page visits and
 * on every form that becomes a lead, so the Marketing Engine can link a lead to
 * the visit that brought it exactly; plus stored CTA click events.
 */
return new class extends Migration
{
    private const TABLES = [
        'page_visits', 'contact_submissions', 'consultation_applications', 'brn_submissions', 'seats',
        'playbook_downloads', 'sales_book_downloads', 'ultimate_funding_downloads',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'visitor_id')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->string('visitor_id', 64)->nullable()->index();
                $t->string('visit_session_id', 64)->nullable()->index();
            });
        }

        if (! Schema::hasTable('tracked_events')) {
            Schema::create('tracked_events', function (Blueprint $t) {
                $t->id();
                $t->string('event_key', 60);
                $t->string('label', 120)->nullable();
                $t->string('target_url', 500)->nullable();
                $t->string('route_name')->nullable();
                $t->unsignedBigInteger('page_visit_id')->nullable()->index();
                $t->string('visitor_id', 64)->nullable()->index();
                $t->string('visit_session_id', 64)->nullable()->index();
                $t->json('payload')->nullable();
                $t->timestamps();
                $t->index(['event_key', 'created_at']);
                $t->index('updated_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tracked_events');
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'visitor_id')) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->dropIndex($table.'_visitor_id_index');
                    $t->dropIndex($table.'_visit_session_id_index');
                    $t->dropColumn(['visitor_id', 'visit_session_id']);
                });
            }
        }
    }
};
