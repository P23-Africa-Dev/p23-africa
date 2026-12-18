<?php

namespace App\Actions\Events;

use App\Models\Event;
use App\Models\EventUpdateHistory;
use App\Services\EventUpdateNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mews\Purifier\Facades\Purifier;

/**
 * Create / update an event. Shared by the admin dashboard and the
 * Marketing Engine bridge so both follow exactly the same rules.
 */
class SaveEvent
{
    public const TRANSLATABLE = ['title', 'subtitle', 'description', 'venue'];

    public const BOOKING_FIELDS = ['name', 'email', 'phone', 'job_title', 'organization', 'location', 'industry', 'expectations', 'referral_source'];

    public function __construct(private readonly EventUpdateNotificationService $notifications) {}

    /**
     * Validation rules (the old admin rules). Image rules are added by callers
     * because the dashboard uploads a file and the bridge sends base64.
     *
     * @return array<string, mixed>
     */
    public static function rules(bool $creating): array
    {
        return array_filter([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'description' => 'required|string',
            'link' => 'nullable|url',
            'event_date' => $creating ? 'required|date|after_or_equal:today' : 'required|date',
            'event_time' => 'required',
            'venue' => 'required|string|max:255',
            'visibility' => $creating ? 'required|in:public,private' : null,
            'display' => 'required|in:open_to_all,event_only,brn_only',
            'booking_fields' => 'nullable|array',
            'booking_fields.*' => 'string',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data  validated input (without image)
     * @param  array<string, array<string, string|null>>  $translations
     */
    public function create(array $data, array $translations, ?string $imagePath): Event
    {
        $data = $this->normalize($data, $data['visibility'] ?? 'public');
        $data['image'] = $imagePath;

        $event = Event::create($data);
        $event->syncTranslations($this->cleanTranslations($translations), self::TRANSLATABLE);

        return $event;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, array<string, string|null>>  $translations
     * @param  string|false|null  $imagePath  new path, false = remove, null = keep
     * @return array{event: Event, changes: array, notified: int}
     */
    public function update(Event $event, array $data, array $translations, string|false|null $imagePath, bool $notifyAttendees, ?int $actorId): array
    {
        $data = $this->normalize($data, $event->visibility);
        unset($data['visibility']); // visibility is fixed after creation

        if ($imagePath === false) {
            $data['image'] = null;
        } elseif ($imagePath !== null) {
            $data['image'] = $imagePath;
        }

        $changes = $this->notifications->detectChanges($event, $data);
        $history = null;

        DB::transaction(function () use ($event, $data, $translations, $changes, $notifyAttendees, $actorId, &$history) {
            $event->update($data);
            $event->syncTranslations($this->cleanTranslations($translations), self::TRANSLATABLE);

            $history = EventUpdateHistory::create([
                'event_id' => $event->id,
                'updated_by' => $actorId,
                'changed_fields' => $changes['changed_fields'],
                'old_values' => $changes['old_values'],
                'new_values' => $changes['new_values'],
                'notifications_requested' => $notifyAttendees,
                'notified_attendees_count' => 0,
            ]);
        });

        $notified = 0;
        if ($notifyAttendees && ! empty($changes['changed_fields'])) {
            $notified = $this->notifications->sendNotifications($event, $changes, $actorId);
            $history?->update(['notified_attendees_count' => $notified]);
        }

        return ['event' => $event->fresh(), 'changes' => $changes, 'notified' => $notified];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data, string $visibility): array
    {
        $link = $data['link'] ?? null;
        if ($visibility === 'public') {
            if ($link && ! preg_match('/^https?:\/\//', $link)) {
                $link = 'https://'.$link;
            }
            $data['link'] = $link;
        } else {
            $data['link'] = null;
        }

        $fields = $data['booking_fields'] ?? null;
        $data['booking_fields'] = is_array($fields) && $fields !== [] ? array_values($fields) : ['name', 'email'];
        $data['description'] = Purifier::clean((string) ($data['description'] ?? ''));
        $data['slug'] = Str::slug((string) $data['title']);

        return $data;
    }

    /**
     * @param  array<string, array<string, string|null>>  $translations
     * @return array<string, array<string, string|null>>
     */
    private function cleanTranslations(array $translations): array
    {
        foreach (['fr', 'de', 'nl'] as $locale) {
            if (isset($translations[$locale]['description']) && is_string($translations[$locale]['description'])) {
                $translations[$locale]['description'] = Purifier::clean($translations[$locale]['description']);
            }
        }

        return $translations;
    }
}
