<?php

namespace App\Http\Controllers\Bridge;

use App\Actions\Consultations\ManageConsultation;
use App\Bridge\BridgeActor;
use App\Bridge\RecordSerializer;
use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ConsultationApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Applications › Consultations — write actions for the Marketing Engine.
 * Uses the same ManageConsultation action as the admin dashboard.
 *
 * Responses carry the application plus every child record that changed
 * ("related": {resource: [records]}) so the engine's mirror updates at once.
 */
class ConsultationActionController extends Controller
{
    public function __construct(private readonly ManageConsultation $consultations) {}

    public function reply(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(['message' => 'required|string|min:1|max:1000']);
        $application = ConsultationApplication::query()->findOrFail($id);
        $actor = BridgeActor::fromRequest($request);

        $result = $this->consultations->reply(
            $application,
            $validated['message'],
            $actor->user()?->name ?? $actor->name() ?? 'P23 Africa Admin',
            $actor->user()?->email ?? $actor->email() ?? 'contact@p23africa.com'
        );

        $actor->log('Replied to consultation application', $application, ['email_sent' => $result['email_sent']]);

        return $this->respond($id, ['chat_messages' => [$result['message']->id]], ['email_sent' => $result['email_sent']]);
    }

    public function markMessageRead(Request $request, int $messageId): JsonResponse
    {
        $message = $this->consultations->markMessageRead(ChatMessage::query()->findOrFail($messageId));

        return response()->json(['data' => RecordSerializer::fetch('chat_messages', [$message->id])[$message->id] ?? null]);
    }

    public function sendPaymentInstructions(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(['instructions' => 'required|string|min:10|max:5000']);
        $application = ConsultationApplication::query()->findOrFail($id);

        $sent = $this->consultations->sendPaymentInstructions($application, $validated['instructions']);
        BridgeActor::fromRequest($request)->log('Sent payment assistance instructions', $application, ['email_sent' => $sent]);

        return $this->respond($id, extra: ['email_sent' => $sent]);
    }

    public function markPaid(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);
        $application = ConsultationApplication::query()->findOrFail($id);
        $actor = BridgeActor::fromRequest($request);

        $created = $this->consultations->markAssistedPaymentReceived(
            $application,
            $validated['reference'] ?? null,
            $validated['notes'] ?? null,
            $actor->user()?->id,
            $actor->user()?->name ?? $actor->name()
        );

        $actor->log('Recorded assisted consultation payment', $application, ['created' => $created]);

        return $this->respond($id, ['consultation_payments' => $application->payments()->pluck('id')->all()], ['created' => $created]);
    }

    public function schedule(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'session_date' => 'required|date_format:Y-m-d',
            'session_time' => 'required|date_format:H:i',
            'timezone' => 'required|timezone:all',
        ]);
        $application = ConsultationApplication::query()->findOrFail($id);

        try {
            $result = $this->consultations->schedule($application, $validated['session_date'], $validated['session_time'], $validated['timezone']);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Scheduling failed: '.$e->getMessage()], 502);
        }

        BridgeActor::fromRequest($request)->log('Manually scheduled consultation & sent meeting emails', $application, [
            'session_date' => $validated['session_date'],
            'session_time' => $validated['session_time'],
            'meet_link' => $result['meet_link'],
        ]);

        return $this->respond($id, ['scheduled_sessions' => [$result['session']->id]], [
            'meet_link' => $result['meet_link'],
            'client_email_sent' => $result['client_email_sent'],
            'admin_email_sent' => $result['admin_email_sent'],
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $application = ConsultationApplication::query()->findOrFail($id);
        $this->consultations->delete($application);

        BridgeActor::fromRequest($request)->log('Deleted consultation application', properties: ['email' => $application->email, 'id' => $id]);

        return response()->json(['deleted' => [$id]]);
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
        ]);

        $deleted = [];
        foreach (ConsultationApplication::query()->whereIn('id', $validated['ids'])->get() as $application) {
            $this->consultations->delete($application);
            $deleted[] = (int) $application->id;
        }

        BridgeActor::fromRequest($request)->log('Bulk deleted '.count($deleted).' consultation application(s)', properties: ['ids' => $deleted]);

        return response()->json(['deleted' => $deleted]);
    }

    /**
     * @param  array<string, list<int>>  $related
     * @param  array<string, mixed>  $extra
     */
    private function respond(int $id, array $related = [], array $extra = []): JsonResponse
    {
        $relatedRecords = [];
        foreach ($related as $resource => $ids) {
            $relatedRecords[$resource] = array_values(RecordSerializer::fetch($resource, $ids));
        }

        return response()->json([
            'data' => RecordSerializer::fetch('consultation_applications', [$id])[$id] ?? null,
            'related' => (object) $relatedRecords,
        ] + $extra);
    }
}
