<?php

namespace App\Http\Controllers\Bridge;

use App\Actions\Brn\ReviewBrnSubmission;
use App\Bridge\BridgeActor;
use App\Bridge\RecordSerializer;
use App\Http\Controllers\Controller;
use App\Models\BrnSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Applications › BRN — write actions for the Marketing Engine.
 * Uses the same ReviewBrnSubmission action as the admin dashboard.
 */
class BrnActionController extends Controller
{
    public function __construct(private readonly ReviewBrnSubmission $review) {}

    public function approve(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(['tier' => ['required', 'in:'.implode(',', ReviewBrnSubmission::TIERS)]]);

        $submission = $this->review->approve(BrnSubmission::query()->findOrFail($id), $validated['tier']);
        $emailSent = $this->attempt(fn () => $this->review->sendApprovedEmail($submission));

        BridgeActor::fromRequest($request)->log('Approved BRN application as '.$validated['tier'], $submission, ['email_sent' => $emailSent]);

        return $this->respond($id, $emailSent);
    }

    public function decline(Request $request, int $id): JsonResponse
    {
        $submission = $this->review->decline(BrnSubmission::query()->findOrFail($id));
        $emailSent = $this->attempt(fn () => $this->review->sendDeclinedEmail($submission));

        BridgeActor::fromRequest($request)->log('Declined BRN application', $submission, ['email_sent' => $emailSent]);

        return $this->respond($id, $emailSent);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $submission = BrnSubmission::query()->findOrFail($id);
        $submission->delete();

        BridgeActor::fromRequest($request)->log('Deleted BRN application #'.$id, properties: ['email' => $submission->email]);

        return response()->json(['deleted' => [$id]]);
    }

    /**
     * The status change is already saved; a mail failure must not hide that.
     */
    private function attempt(callable $send): bool
    {
        try {
            $send();

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    private function respond(int $id, bool $emailSent): JsonResponse
    {
        return response()->json([
            'data' => RecordSerializer::fetch('brn_submissions', [$id])[$id] ?? null,
            'email_sent' => $emailSent,
        ]);
    }
}
