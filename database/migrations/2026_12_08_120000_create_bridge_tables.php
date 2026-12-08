<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pending changes to push to the Marketing Engine. One undelivered row
        // per (resource, record): repeated saves (e.g. draft autosave) coalesce.
        Schema::create('bridge_outbox', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('resource', 64);
            $table->unsignedBigInteger('record_id');
            $table->string('action', 16); // upsert | delete
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['delivered_at', 'failed_at', 'available_at'], 'bridge_outbox_pending_idx');
            $table->index(['resource', 'record_id']);
        });

        // Tombstones so the engine's reconciliation pull can see deletions.
        Schema::create('bridge_deletions', function (Blueprint $table) {
            $table->id();
            $table->string('resource', 64);
            $table->unsignedBigInteger('record_id');
            $table->timestamp('deleted_at');

            $table->index(['resource', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bridge_deletions');
        Schema::dropIfExists('bridge_outbox');
    }
};
