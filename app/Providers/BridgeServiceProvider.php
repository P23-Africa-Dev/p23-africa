<?php

namespace App\Providers;

use App\Bridge\BridgeObserver;
use App\Bridge\BridgeOutbox;
use App\Bridge\BridgeResources;
use App\Bridge\OutboxDispatcher;
use App\Http\Middleware\VerifyBridgeRequest;
use App\Models\ContentTranslation;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Throwable;

/**
 * Marketing Engine bridge: observers, signed API routes and
 * flush-on-terminate. Inert unless BRIDGE_ENABLED=true.
 */
class BridgeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware(['api', VerifyBridgeRequest::class])
            ->prefix('api/bridge/v1')
            ->name('bridge.')
            ->group(base_path('routes/bridge.php'));

        // Observers are always attached; BridgeOutbox::record() is a no-op
        // while BRIDGE_ENABLED=false.
        foreach (BridgeResources::pushedModels() as $model) {
            $model::observe(BridgeObserver::class);
        }

        ContentTranslation::saved(fn (ContentTranslation $t) => BridgeObserver::translationChanged($t));
        ContentTranslation::deleted(fn (ContentTranslation $t) => BridgeObserver::translationChanged($t));

        if (config('bridge.flush_on_terminate') && ! $this->app->runningInConsole()) {
            $this->app->terminating(function () {
                if (! BridgeOutbox::$dirty) {
                    return;
                }

                try {
                    app(OutboxDispatcher::class)->flush(maxBatches: 2);
                } catch (Throwable $e) {
                    report($e);
                }
            });
        }
    }
}
