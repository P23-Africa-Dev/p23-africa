<?php

namespace App\Console\Commands;

use App\Bridge\BridgeOutbox;
use Illuminate\Console\Command;

class BridgeStatusCommand extends Command
{
    protected $signature = 'bridge:status {--retry-failed : Re-queue changes that exhausted their retries}';

    protected $description = 'Show the Marketing Engine bridge outbox state';

    public function handle(): int
    {
        if ($this->option('retry-failed')) {
            $count = BridgeOutbox::query()->whereNotNull('failed_at')->whereNull('delivered_at')
                ->update(['failed_at' => null, 'attempts' => 0, 'available_at' => null]);
            $this->info("Re-queued {$count} failed change(s).");
        }

        $this->table(['Setting', 'Value'], [
            ['enabled', config('bridge.enabled') ? 'yes' : 'no'],
            ['webhook_url', (string) config('bridge.webhook_url') ?: '(not set)'],
            ['secret', config('bridge.secret') ? 'set' : '(not set)'],
            ['pending', BridgeOutbox::query()->whereNull('delivered_at')->whereNull('failed_at')->count()],
            ['failed', BridgeOutbox::query()->whereNotNull('failed_at')->whereNull('delivered_at')->count()],
            ['delivered (24h)', BridgeOutbox::query()->where('delivered_at', '>=', now()->subDay())->count()],
        ]);

        $lastError = BridgeOutbox::query()->whereNotNull('last_error')->latest('updated_at')->value('last_error');
        if ($lastError) {
            $this->warn('Last error: '.$lastError);
        }

        return self::SUCCESS;
    }
}
