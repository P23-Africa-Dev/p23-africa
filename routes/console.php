<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Marketing Engine bridge: push queued changes (requires the cPanel cron
// `* * * * * php /path/to/artisan schedule:run`). Also prunes delivered rows.
\Illuminate\Support\Facades\Schedule::command('bridge:flush')->everyMinute()->withoutOverlapping(5);
\Illuminate\Support\Facades\Schedule::call(function () {
    \App\Bridge\BridgeOutbox::query()->where('delivered_at', '<', now()->subDays(7))->delete();
    \Illuminate\Support\Facades\DB::table('bridge_deletions')->where('deleted_at', '<', now()->subDays(30))->delete();
})->daily()->name('bridge:prune');
