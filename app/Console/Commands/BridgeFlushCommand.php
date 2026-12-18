<?php

namespace App\Console\Commands;

use App\Bridge\OutboxDispatcher;
use Illuminate\Console\Command;

class BridgeFlushCommand extends Command
{
    protected $signature = 'bridge:flush {--batches=20 : Max batches to send in this run}';

    protected $description = 'Push pending changes to the P23 Marketing Engine';

    public function handle(OutboxDispatcher $dispatcher): int
    {
        if (! config('bridge.enabled')) {
            $this->warn('Bridge is disabled (BRIDGE_ENABLED=false).');

            return self::SUCCESS;
        }

        $stats = $dispatcher->flush((int) $this->option('batches'));

        $this->info("Delivered {$stats['delivered']} change(s) in {$stats['batches']} batch(es); {$stats['failed']} will be retried.");

        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
