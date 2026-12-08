<?php

namespace App\Bridge;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * @property int $id
 * @property string $uuid
 * @property string $resource
 * @property int $record_id
 * @property string $action
 * @property int $attempts
 */
class BridgeOutbox extends Model
{
    public const ACTION_UPSERT = 'upsert';

    public const ACTION_DELETE = 'delete';

    protected $table = 'bridge_outbox';

    protected $guarded = [];

    protected $casts = [
        'available_at' => 'datetime',
        'delivered_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    /** Set when a change was queued during this request (used by flush-on-terminate). */
    public static bool $dirty = false;

    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('delivered_at')
            ->whereNull('failed_at')
            ->where(fn (Builder $q) => $q->whereNull('available_at')->orWhere('available_at', '<=', now()));
    }

    /**
     * Queue a change. Coalesces with an undelivered row for the same record,
     * so the engine always receives the latest state once.
     *
     * Never throws: mirroring must not break the website.
     */
    public static function record(string $resource, int $recordId, string $action): void
    {
        if (! config('bridge.enabled')) {
            return;
        }

        try {
            DB::transaction(function () use ($resource, $recordId, $action) {
                if ($action === self::ACTION_DELETE) {
                    DB::table('bridge_deletions')->insert([
                        'resource' => $resource,
                        'record_id' => $recordId,
                        'deleted_at' => now(),
                    ]);
                }

                $pending = static::query()
                    ->where('resource', $resource)
                    ->where('record_id', $recordId)
                    ->whereNull('delivered_at')
                    ->whereNull('failed_at')
                    ->lockForUpdate()
                    ->first();

                if ($pending) {
                    $pending->forceFill([
                        'action' => $action,
                        'available_at' => null,
                        'attempts' => 0,
                        'last_error' => null,
                    ])->save();

                    return;
                }

                static::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'resource' => $resource,
                    'record_id' => $recordId,
                    'action' => $action,
                ]);
            });

            static::$dirty = true;
        } catch (Throwable $e) {
            report($e);
        }
    }
}
