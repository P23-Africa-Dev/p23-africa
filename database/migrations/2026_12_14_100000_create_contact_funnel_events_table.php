<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_funnel_events', function (Blueprint $table) {
            $table->id();
            $table->string('flow_id', 64);
            $table->string('event', 30);
            $table->string('detail', 50)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['event', 'created_at']);
            $table->index('flow_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_funnel_events');
    }
};
