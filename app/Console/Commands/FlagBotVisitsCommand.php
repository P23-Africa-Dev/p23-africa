<?php

namespace App\Console\Commands;

use App\Models\PageVisit;
use App\Support\BotDetector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Marks historical page visits that came from bots, scripts or monitors,
 * so the analytics dashboard only counts people.
 */
class FlagBotVisitsCommand extends Command
{
    protected $signature = 'analytics:flag-bots {--chunk=1000 : Rows per batch} {--dry-run : Count only, change nothing}';

    protected $description = 'Flag existing page visits from bots/scripts (is_bot) using their stored user agent';

    public function handle(): int
    {
        $chunk = max(100, (int) $this->option('chunk'));
        $dryRun = (bool) $this->option('dry-run');
        $checked = 0;
        $flagged = 0;

        PageVisit::query()
            ->where(function ($query) {
                $query->where('is_bot', false)->orWhereNull('is_bot');
            })
            ->select(['id', 'user_agent'])
            ->chunkById($chunk, function ($visits) use (&$checked, &$flagged, $dryRun) {
                $botIds = [];
                foreach ($visits as $visit) {
                    $checked++;
                    if (BotDetector::isBotUserAgent($visit->user_agent)) {
                        $botIds[] = $visit->id;
                    }
                }

                $flagged += count($botIds);
                if (!$dryRun && $botIds) {
                    PageVisit::whereIn('id', $botIds)->update(['is_bot' => true]);
                }
            });

        if (!$dryRun) {
            foreach (['analytics_filter_options', 'analytics_filter_options_humans'] as $key) {
                Cache::forget($key);
            }
        }

        $this->info(sprintf(
            '%s %d of %d visits as bots.',
            $dryRun ? 'Would flag' : 'Flagged',
            $flagged,
            $checked
        ));

        return self::SUCCESS;
    }
}
