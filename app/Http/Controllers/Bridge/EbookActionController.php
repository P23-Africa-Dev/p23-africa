<?php

namespace App\Http\Controllers\Bridge;

use App\Bridge\BridgeActor;
use App\Bridge\RecordSerializer;
use App\Http\Controllers\Controller;
use App\Mail\SalesBookDownloadMail;
use App\Models\PlaybookDownload;
use App\Models\SalesBookDownload;
use App\Models\UltimateFundingDownload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Content › Ebook downloads (playbook, funding-readiness "sales book",
 * ultimate funding). Mirrors the admin Playbook / SalesBook / UltimateFunding pages.
 */
class EbookActionController extends Controller
{
    private const TYPES = [
        'playbook' => ['model' => PlaybookDownload::class, 'resource' => 'playbook_downloads'],
        'sales-book' => ['model' => SalesBookDownload::class, 'resource' => 'sales_book_downloads'],
        'ultimate-funding' => ['model' => UltimateFundingDownload::class, 'resource' => 'ultimate_funding_downloads'],
    ];

    public function destroy(Request $request, string $type, int $id): JsonResponse
    {
        $config = self::TYPES[$type] ?? abort(404);
        $record = $config['model']::query()->findOrFail($id);
        $record->delete();

        BridgeActor::fromRequest($request)->log("Deleted {$type} download #{$id}", properties: ['email' => $record->email]);

        return response()->json(['deleted' => [$id]]);
    }

    public function updateSalesBookPhone(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(['phone' => 'required|string|max:50']);
        $record = SalesBookDownload::query()->findOrFail($id);
        $record->phone = $validated['phone'];
        $record->save();

        BridgeActor::fromRequest($request)->log('Updated funding readiness download phone', $record);

        return response()->json(['data' => RecordSerializer::fetch('sales_book_downloads', [$id])[$id] ?? null]);
    }

    /**
     * Re-send the funding readiness guide to everyone whose email never went out.
     */
    public function resendFundingPending(Request $request): JsonResponse
    {
        $pending = SalesBookDownload::query()->whereNull('email_sent_at')->get();
        $sent = [];
        $failed = [];

        foreach ($pending as $download) {
            try {
                Mail::to($download->email)->send(new SalesBookDownloadMail($download));
                $download->update(['email_sent_at' => now()]);
                $sent[] = $download->id;
            } catch (\Throwable $e) {
                $failed[] = $download->email;
                Log::error('Failed to resend funding readiness email', ['email' => $download->email, 'error' => $e->getMessage()]);
            }
        }

        BridgeActor::fromRequest($request)->log('Resent pending funding readiness emails', properties: [
            'sent_count' => count($sent),
            'failed_count' => count($failed),
        ]);

        return response()->json([
            'sent_count' => count($sent),
            'failed_count' => count($failed),
            'failed_emails' => $failed,
            'records' => array_values(RecordSerializer::fetch('sales_book_downloads', $sent)),
        ]);
    }
}
