<?php

namespace App\Bridge;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Delivers pending outbox rows to the Marketing Engine webhook.
 *
 * Each batch reads the CURRENT state of the records at send time, so a
 * record edited many times is sent once, as it is now. A record that no
 * longer exists is sent as a delete.
 */
class OutboxDispatcher
{
    /**
     * @return array{delivered: int, failed: int, batches: int}
     */
    public function flush(int $maxBatches = 20): array
    {
        $stats = ['delivered' => 0, 'failed' => 0, 'batches' => 0];

        if (! config('bridge.enabled') || ! config('bridge.webhook_url') || ! config('bridge.secret')) {
            return $stats;
        }

        // Cron and flush-on-terminate may overlap; only one sender at a time.
        $lock = Cache::lock('bridge:flush', 120);
        if (! $lock->get()) {
            return $stats;
        }

        try {
            while ($stats['batches'] < $maxBatches) {
                $batch = BridgeOutbox::query()->pending()->orderBy('id')->limit(config('bridge.batch_size', 100))->get();

                if ($batch->isEmpty()) {
                    break;
                }

                $stats['batches']++;

                if ($this->send($batch)) {
                    $stats['delivered'] += $batch->count();
                } else {
                    $stats['failed'] += $batch->count();
                    break; // engine unreachable; stop and retry later
                }
            }
        } finally {
            $lock->release();
        }

        return $stats;
    }

    /**
     * @param  Collection<int, BridgeOutbox>  $batch
     */
    private function send(Collection $batch): bool
    {
        try {
            $body = json_encode(['changes' => $this->buildChanges($batch)], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            $url = (string) config('bridge.webhook_url');
            $parts = parse_url($url);
            $pathWithQuery = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');

            $response = Http::timeout((int) config('bridge.timeout', 10))
                ->withHeaders(BridgeSignature::headers((string) config('bridge.secret'), 'POST', $pathWithQuery, $body))
                ->withBody($body, 'application/json')
                ->acceptJson()
                ->post($url);

            if ($response->successful()) {
                BridgeOutbox::query()->whereKey($batch->modelKeys())->update(['delivered_at' => now(), 'last_error' => null]);

                return true;
            }

            $this->markFailedAttempt($batch, 'HTTP '.$response->status().': '.mb_substr($response->body(), 0, 500));
        } catch (Throwable $e) {
            $this->markFailedAttempt($batch, mb_substr($e->getMessage(), 0, 500));
        }

        return false;
    }

    /**
     * @param  Collection<int, BridgeOutbox>  $batch
     * @return list<array<string, mixed>>
     */
    private function buildChanges(Collection $batch): array
    {
        $changes = [];

        foreach ($batch->groupBy('resource') as $resource => $rows) {
            $upsertIds = $rows->where('action', BridgeOutbox::ACTION_UPSERT)->pluck('record_id')->map(fn ($id) => (int) $id)->all();
            $records = RecordSerializer::fetch($resource, $upsertIds);

            foreach ($rows as $row) {
                $data = $row->action === BridgeOutbox::ACTION_UPSERT ? ($records[$row->record_id] ?? null) : null;

                $changes[] = [
                    'event_id' => $row->uuid,
                    'resource' => $resource,
                    'id' => (int) $row->record_id,
                    'action' => $data === null ? BridgeOutbox::ACTION_DELETE : BridgeOutbox::ACTION_UPSERT,
                    'data' => $data,
                    'occurred_at' => $row->updated_at?->toIso8601String(),
                ];
            }
        }

        return $changes;
    }

    /**
     * @param  Collection<int, BridgeOutbox>  $batch
     */
    private function markFailedAttempt(Collection $batch, string $error): void
    {
        $max = (int) config('bridge.max_attempts', 12);

        foreach ($batch as $row) {
            $attempts = $row->attempts + 1;
            // 1, 2, 4, 8 … minutes, capped at 1 hour.
            $delayMinutes = min(60, 2 ** ($attempts - 1));

            $row->forceFill([
                'attempts' => $attempts,
                'last_error' => $error,
                'available_at' => now()->addMinutes($delayMinutes),
                'failed_at' => $attempts >= $max ? now() : null,
            ])->save();
        }
    }
}
