<?php

namespace App\Http\Controllers\Bridge;

use App\Bridge\BridgeOutbox;
use App\Bridge\BridgeResources;
use App\Bridge\RecordSerializer;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pull API used by the Marketing Engine for the initial import and for
 * periodic reconciliation (a safety net for missed webhooks).
 *
 * Timestamps are exchanged in this app's own format/timezone
 * ("Y-m-d H:i:s", APP_TIMEZONE) and must be passed back unchanged.
 */
class SyncController extends Controller
{
    private const DATETIME = 'Y-m-d H:i:s';

    public function ping(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'app' => config('app.name'),
            'timezone' => config('app.timezone'),
            'server_time' => now()->format(self::DATETIME),
            'resources' => collect(BridgeResources::RESOURCES)->map(fn (array $c) => ['push' => $c['push']]),
            'outbox' => [
                'pending' => BridgeOutbox::query()->whereNull('delivered_at')->whereNull('failed_at')->count(),
                'failed' => BridgeOutbox::query()->whereNotNull('failed_at')->count(),
            ],
        ]);
    }

    /**
     * GET /records/{resource}?after_id=0&limit=500
     */
    public function records(Request $request, string $resource): JsonResponse
    {
        $config = $this->resolve($resource);
        $request->validate(['after_id' => ['nullable', 'integer', 'min:0'], 'limit' => ['nullable', 'integer', 'min:1']]);

        $limit = $this->limit($request);
        $rows = DB::table($config['table'])
            ->where('id', '>', (int) $request->query('after_id', 0))
            ->orderBy('id')
            ->limit($limit + 1)
            ->get();

        $hasMore = $rows->count() > $limit;
        $rows = $rows->take($limit);

        return response()->json([
            'data' => RecordSerializer::serialize($resource, $rows),
            'next_after_id' => $hasMore ? (int) $rows->last()->id : null,
            'has_more' => $hasMore,
            'server_time' => now()->format(self::DATETIME),
        ]);
    }

    /**
     * GET /changes/{resource}?since=2026-12-08 10:00:00&cursor=...&limit=500
     *
     * Records with updated_at >= since, ordered by (updated_at, id).
     * The first page (no cursor) also lists ids deleted since `since`.
     */
    public function changes(Request $request, string $resource): JsonResponse
    {
        $config = $this->resolve($resource);
        $request->validate([
            'since' => ['required', 'date_format:'.self::DATETIME],
            'cursor' => ['nullable', 'string'],
            'limit' => ['nullable', 'integer', 'min:1'],
        ]);

        $since = (string) $request->query('since');
        $limit = $this->limit($request);
        $serverTime = now()->format(self::DATETIME);

        $query = DB::table($config['table'])
            ->where('updated_at', '>=', $since)
            ->orderBy('updated_at')
            ->orderBy('id');

        if ($cursor = $this->decodeCursor($request->query('cursor'))) {
            [$cursorTime, $cursorId] = $cursor;
            $query->where(fn ($q) => $q->where('updated_at', '>', $cursorTime)
                ->orWhere(fn ($q) => $q->where('updated_at', $cursorTime)->where('id', '>', $cursorId)));
        }

        $rows = $query->limit($limit + 1)->get();
        $hasMore = $rows->count() > $limit;
        $rows = $rows->take($limit);

        $deleted = $request->filled('cursor') ? [] : DB::table('bridge_deletions')
            ->where('resource', $resource)
            ->where('deleted_at', '>=', $since)
            ->pluck('record_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $last = $rows->last();

        return response()->json([
            'data' => RecordSerializer::serialize($resource, $rows),
            'deleted' => $deleted,
            'next_cursor' => $hasMore && $last ? $this->encodeCursor((string) $last->updated_at, (int) $last->id) : null,
            'has_more' => $hasMore,
            'server_time' => $serverTime,
        ]);
    }

    /**
     * GET /ids/{resource}
     */
    public function ids(string $resource): JsonResponse
    {
        $config = $this->resolve($resource);

        if (! $config['push']) {
            return response()->json(['message' => 'Id listing is only available for pushed resources.', 'code' => 'unsupported_resource'], 422);
        }

        return response()->json([
            'data' => DB::table($config['table'])->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->values(),
            'server_time' => now()->format(self::DATETIME),
        ]);
    }

    /**
     * @return array{model: class-string, table: string, push: bool}
     */
    private function resolve(string $resource): array
    {
        abort_unless(BridgeResources::exists($resource), 404, 'Unknown resource.');

        return BridgeResources::get($resource);
    }

    private function limit(Request $request): int
    {
        $max = (int) config('bridge.page_size', 500);

        return max(1, min($max, (int) $request->query('limit', $max)));
    }

    private function encodeCursor(string $updatedAt, int $id): string
    {
        return rtrim(strtr(base64_encode($updatedAt.'|'.$id), '+/', '-_'), '=');
    }

    /**
     * @return array{0: string, 1: int}|null
     */
    private function decodeCursor(mixed $cursor): ?array
    {
        if (! is_string($cursor) || $cursor === '') {
            return null;
        }

        $decoded = base64_decode(strtr($cursor, '-_', '+/'), true);
        if ($decoded === false || ! str_contains($decoded, '|')) {
            abort(422, 'Invalid cursor.');
        }

        [$time, $id] = explode('|', $decoded, 2);

        return [$time, (int) $id];
    }
}
