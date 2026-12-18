<?php

namespace App\Http\Controllers\Bridge;

use App\Bridge\BridgeActor;
use App\Http\Controllers\Controller;
use App\Models\PageVisit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Applications › Click reports — the "backfill countries" action.
 * (Reports and exports are served from the engine's mirror.)
 */
class ClickActionController extends Controller
{
    public function backfillCountries(Request $request): JsonResponse
    {
        $validated = $request->validate(['limit' => 'nullable|integer|min:1|max:500']);
        $limit = (int) ($validated['limit'] ?? 50);

        try {
            Artisan::call('analytics:backfill-countries', ['--limit' => $limit]);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Failed to update country data: '.$e->getMessage()], 502);
        }

        $remaining = PageVisit::query()
            ->where(fn ($q) => $q->where('country', 'Others')->orWhere('country', 'Unknown')->orWhereNull('country'))
            ->whereNotNull('ip_address')
            ->where('ip_address', '!=', '127.0.0.1')
            ->where('ip_address', 'not like', '192.168.%')
            ->where('ip_address', 'not like', '10.%')
            ->count();

        BridgeActor::fromRequest($request)->log('Ran click report country backfill', properties: ['limit' => $limit, 'remaining' => $remaining]);

        return response()->json([
            'message' => 'Country data updated.',
            'processed' => $limit,
            'remaining' => $remaining,
            'output' => trim(Artisan::output()),
        ]);
    }
}
