<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('page_visits', 'is_bot')) {
            return;
        }

        Schema::table('page_visits', function (Blueprint $table) {
            $table->boolean('is_bot')->default(false)->after('is_unique_visitor');
            $table->index(['is_bot', 'created_at']);
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('page_visits', 'is_bot')) {
            return;
        }

        Schema::table('page_visits', function (Blueprint $table) {
            $table->dropIndex(['is_bot', 'created_at']);
            $table->dropColumn('is_bot');
        });
    }
};
