<?php

namespace App\Http\Controllers\Bridge;

use App\Bridge\BridgeActor;
use App\Http\Controllers\Controller;
use App\Models\ContactSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Content › Contact submissions — write actions for the Marketing Engine.
 * (Listing, viewing and exports are served from the engine's mirror.)
 */
class ContactActionController extends Controller
{
    public function destroy(Request $request, int $id): JsonResponse
    {
        $contact = ContactSubmission::query()->findOrFail($id);
        $contact->delete();

        BridgeActor::fromRequest($request)->log('Deleted contact submission #'.$id, properties: ['email' => $contact->email]);

        return response()->json(['deleted' => [$id]]);
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
        ]);

        // Per model so observers (and the mirror) see each deletion.
        $deleted = ContactSubmission::query()
            ->whereIn('id', $validated['ids'])
            ->get()
            ->each
            ->delete()
            ->modelKeys();

        BridgeActor::fromRequest($request)->log('Bulk deleted '.count($deleted).' contact submission(s)', properties: ['ids' => $deleted]);

        return response()->json(['deleted' => array_map('intval', $deleted)]);
    }
}
