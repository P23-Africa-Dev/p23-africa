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

// Daily summary of yesterday's contact enquiries, 09:00 London time (same cron as above).
\Illuminate\Support\Facades\Schedule::command('contact:daily-digest')
    ->dailyAt('09:00')
    ->timezone(config('services.contact_digest.timezone', 'Europe/London'))
    ->withoutOverlapping()
    ->onOneServer();

// Delete incomplete contact drafts and unfinished readiness assessments older than 90 days (::prunable).
\Illuminate\Support\Facades\Schedule::command('model:prune', ['--model' => [\App\Models\ContactDraft::class, \App\Models\QuizDraft::class]])
    ->dailyAt('03:30')
    ->timezone(config('services.contact_digest.timezone', 'Europe/London'))
    ->withoutOverlapping();
