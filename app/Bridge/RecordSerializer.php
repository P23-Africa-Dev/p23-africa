<?php

namespace App\Bridge;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Turns raw table rows into bridge records. Rows are sent exactly as stored
 * (JSON columns stay JSON strings, datetimes stay "Y-m-d H:i:s" in the app
 * timezone) so pushed and pulled records are identical. Extras:
 *   _files:        { column: absolute URL } for public-disk paths
 *   _translations: { locale: { field: value } } for translatable resources
 */
final class RecordSerializer
{
    /**
     * Fresh rows for the given ids, keyed by id (missing ids = deleted).
     *
     * @param  list<int>  $ids
     * @return array<int, array<string, mixed>>
     */
    public static function fetch(string $resource, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $config = BridgeResources::get($resource);
        $rows = DB::table($config['table'])->whereIn('id', $ids)->get();

        return self::serialize($resource, $rows)->keyBy('id')->all();
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    public static function serialize(string $resource, Collection $rows): Collection
    {
        $config = BridgeResources::get($resource);
        $translations = ! empty($config['translatable'])
            ? self::translationsFor($config['model'], $rows->pluck('id')->all())
            : [];

        return $rows->map(function (object $row) use ($config, $translations) {
            $record = (array) $row;
            foreach ($config['omit'] ?? [] as $column) {
                unset($record[$column]);
            }

            if (! empty($config['files'])) {
                $record['_files'] = [];
                foreach ($config['files'] as $column) {
                    $path = $record[$column] ?? null;
                    $record['_files'][$column] = $path ? self::fileUrl((string) $path) : null;
                }
            }

            if (! empty($config['translatable'])) {
                $record['_translations'] = (object) ($translations[$record['id']] ?? []);
            }

            return $record;
        })->values();
    }

    private static function fileUrl(string $path): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return Storage::disk('public')->url(ltrim($path, '/'));
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array<string, array<string, string|null>>>
     */
    private static function translationsFor(string $modelClass, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $map = [];
        DB::table('content_translations')
            ->where('translatable_type', $modelClass)
            ->whereIn('translatable_id', $ids)
            ->orderBy('id')
            ->get(['translatable_id', 'locale', 'field', 'value'])
            ->each(function (object $t) use (&$map) {
                $map[$t->translatable_id][$t->locale][$t->field] = $t->value;
            });

        return $map;
    }
}
