<?php

namespace App\Http\Controllers\Bridge;

use App\Actions\Events\SaveEvent;
use App\Actions\Events\SendEventEmails;
use App\Bridge\BridgeActor;
use App\Bridge\BridgeUpload;
use App\Bridge\RecordSerializer;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Content › Events — write actions for the Marketing Engine.
 * Same rules, sanitising, translations and attendee emails as the admin dashboard.
 */
class EventActionController extends Controller
{
    private const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/gif'];

    public function __construct(private readonly SaveEvent $save) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(SaveEvent::rules(true) + [
            'image' => 'nullable|array',
            'translations' => 'nullable|array',
        ]);

        $imagePath = $request->filled('image')
            ? BridgeUpload::store($request->input('image'), 'image', 'events', self::IMAGE_MIMES, 2048)
            : null;

        $event = $this->save->create($this->eventFields($validated), (array) $request->input('translations', []), $imagePath);

        BridgeActor::fromRequest($request)->log('Created event', $event, ['title' => $event->title, 'event_date' => $event->event_date]);

        return $this->respond($event->id, status: 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $event = Event::query()->findOrFail($id);

        $validated = $request->validate(SaveEvent::rules(false) + [
            'image' => 'nullable|array',
            'remove_image' => 'nullable|boolean',
            'notify_attendees' => 'nullable|boolean',
            'translations' => 'nullable|array',
        ]);

        $oldImage = $event->image;
        $imagePath = null;
        if ($request->filled('image')) {
            $imagePath = BridgeUpload::store($request->input('image'), 'image', 'events', self::IMAGE_MIMES, 2048);
        } elseif ($request->boolean('remove_image') && $oldImage) {
            $imagePath = false;
        }

        $actor = BridgeActor::fromRequest($request);
        $result = $this->save->update(
            $event,
            $this->eventFields($validated),
            (array) $request->input('translations', []),
            $imagePath,
            $request->boolean('notify_attendees'),
            $actor->user()?->id
        );

        if ($imagePath !== null) {
            BridgeUpload::delete($oldImage);
        }

        $actor->log('Updated event', $result['event'], [
            'title' => $result['event']->title,
            'notify_attendees' => $request->boolean('notify_attendees'),
            'changed_fields' => $result['changes']['changed_fields'],
            'notified_attendees_count' => $result['notified'],
        ]);

        return $this->respond($id, [
            'changed_fields' => $result['changes']['changed_fields'],
            'notified' => $result['notified'],
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $event = Event::query()->findOrFail($id);
        $title = $event->title;
        $event->delete();

        BridgeActor::fromRequest($request)->log('Deleted event', properties: ['title' => $title, 'event_id' => $id]);

        return response()->json(['deleted' => [$id]]);
    }

    public function sendReminder(Request $request, int $id, SendEventEmails $emails): JsonResponse
    {
        $validated = $request->validate(['type' => 'required|in:'.implode(',', SendEventEmails::REMINDER_TYPES)]);
        $event = Event::query()->with('seats')->findOrFail($id);

        if ($event->seats->isEmpty()) {
            return response()->json(['message' => 'No registered attendees for this event.'], 422);
        }

        $result = $emails->reminders($event, $validated['type']);
        BridgeActor::fromRequest($request)->log("Sent {$validated['type']} reminder emails manually", $event, $result);

        return $this->respond($id, $result);
    }

    public function sendFeedback(Request $request, int $id, SendEventEmails $emails): JsonResponse
    {
        $event = Event::query()->findOrFail($id);
        $result = $emails->feedbackRequests($event);

        if ($result['attendees'] === 0) {
            return response()->json(['message' => 'No registered attendees for this event.'], 422);
        }

        BridgeActor::fromRequest($request)->log('Sent feedback request emails', $event, $result);

        return $this->respond($id, $result);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function eventFields(array $validated): array
    {
        return array_intersect_key($validated, array_flip([
            'title', 'subtitle', 'description', 'link', 'event_date', 'event_time', 'venue', 'visibility', 'display', 'booking_fields',
        ]));
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function respond(int $id, array $extra = [], int $status = 200): JsonResponse
    {
        return response()->json(['data' => RecordSerializer::fetch('events', [$id])[$id] ?? null] + $extra, $status);
    }
}
