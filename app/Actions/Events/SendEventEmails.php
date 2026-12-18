<?php

namespace App\Actions\Events;

use App\Mail\EventFeedbackMail;
use App\Mail\EventReminderMail;
use App\Models\Event;
use App\Models\Seat;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Manual reminder / feedback emails to an event's attendees.
 * Shared by the admin dashboard and the Marketing Engine bridge.
 */
class SendEventEmails
{
    public const REMINDER_TYPES = ['24hr', '15min'];

    /**
     * @return array{sent: int, failed: int, attendees: int}
     */
    public function reminders(Event $event, string $type): array
    {
        $event->loadMissing('seats');
        $sent = 0;
        $failed = 0;

        foreach ($event->seats as $seat) {
            if (empty($seat->email)) {
                continue;
            }

            try {
                $firstName = explode(' ', (string) $seat->name)[0] ?: 'Guest';
                $link = $event->visibility === 'public'
                    ? $event->link
                    : route('private.access', ['slug' => $event->slug, 'code' => $seat->seat_code]);

                Mail::to($seat->email)->send(new EventReminderMail($seat, $event, $link, $firstName));
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error("Failed to send {$type} reminder to {$seat->email} for event '{$event->title}': ".$e->getMessage());
            }
        }

        if ($event->seats->isNotEmpty()) {
            $type === '24hr' ? $event->reminder_24hr_sent_at = now() : $event->reminder_15min_sent_at = now();
            $event->save();
        }

        return ['sent' => $sent, 'failed' => $failed, 'attendees' => $event->seats->count()];
    }

    /**
     * @return array{sent: int, failed: int, attendees: int}
     */
    public function feedbackRequests(Event $event): array
    {
        $bookings = Seat::where('event_id', $event->id)->get();
        $sent = 0;
        $failed = 0;

        foreach ($bookings as $booking) {
            if (empty($booking->email)) {
                continue;
            }

            try {
                Mail::to($booking->email)->send(new EventFeedbackMail($event, $booking));
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error("Failed to send feedback request to {$booking->email} for event '{$event->title}': ".$e->getMessage());
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'attendees' => $bookings->count()];
    }
}
