<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Events\SaveEvent;
use App\Actions\Events\SendEventEmails;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventClick;
use App\Models\EventClickLog;
use App\Services\EventUpdateNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class EventController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $now = Carbon::now();

        $events = Event::select('*')
            ->orderByRaw("CASE WHEN CONCAT(event_date, ' ', event_time) >= ? THEN 0 ELSE 1 END", [$now])
            ->orderBy('event_date')
            ->orderBy('event_time')
            ->paginate(10);
        // $events = Event::latest()->get();


        return view('admin.events.index', compact('events'));
    }

    public function showBookings(Event $event)
    {
        $bookings = $event->seats()->with('event')->get();
        return view('admin.events.bookings', compact('event', 'bookings'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.events.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'description' => 'required|string',
            'link' => 'nullable|url',
            'event_date' => 'required|date|after_or_equal:today',
            'event_time' => 'required',
            'venue' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'visibility' => 'required|in:public,private',
            'display' => 'required|in:open_to_all,event_only,brn_only',
            'booking_fields' => 'nullable|array',
            'booking_fields.*' => 'string',
        ], [
            'title.required' => 'Event title is required.',
            'title.max' => 'Event title cannot exceed 255 characters.',
            'description.required' => 'Event description is required.',
            'link.url' => 'Please enter a valid URL (e.g., https://example.com).',
            'event_date.required' => 'Event date is required.',
            'event_date.after_or_equal' => 'Event date cannot be in the past.',
            'event_time.required' => 'Event time is required.',
            'venue.required' => 'Event venue is required.',
            'venue.max' => 'Venue name cannot exceed 255 characters.',
            'image.image' => 'The uploaded file must be an image.',
            'image.mimes' => 'Image must be a file of type: jpeg, png, jpg, gif.',
            'image.max' => 'Image size cannot exceed 2MB.',
            'visibility.required' => 'Please select event visibility.',
            'display.required' => 'Please select where to display this event.',
        ]);

        $imagePath = $request->hasFile('image') ? $request->file('image')->store('events', 'public') : null;
        unset($validated['image']);

        $event = app(SaveEvent::class)->create($validated, (array) $request->input('translations', []), $imagePath);

        activity()
            ->causedBy(Auth::user())
            ->performedOn($event)
            ->withProperties(['title' => $event->title, 'event_date' => $event->event_date])
            ->log('Created event');

        return orgRedirect('admin.events.index')->with('success', 'Event created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Event $event)
    {
        return view('admin.events.edit', compact('event'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Event $event, EventUpdateNotificationService $notificationService)
    {
        $notifyAttendees = $request->boolean('send_update_email');

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'description' => 'required|string',
            'link' => 'nullable|url',
            'event_date' => 'required|date',
            'event_time' => 'required',
            'venue' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'display' => 'required|in:open_to_all,event_only,brn_only',
            'booking_fields' => 'nullable|array',
            'booking_fields.*' => 'string',
        ], [
            'title.required' => 'Event title is required.',
            'title.max' => 'Event title cannot exceed 255 characters.',
            'description.required' => 'Event description is required.',
            'link.url' => 'Please enter a valid URL (e.g., https://example.com).',
            'event_date.required' => 'Event date is required.',
            'event_time.required' => 'Event time is required.',
            'venue.required' => 'Event venue is required.',
            'venue.max' => 'Venue name cannot exceed 255 characters.',
            'image.image' => 'The uploaded file must be an image.',
            'image.mimes' => 'Image must be a file of type: jpeg, png, jpg, gif.',
            'image.max' => 'Image size cannot exceed 2MB.',
            'display.required' => 'Please select where to display this event.',
        ]);

        // Image: new upload replaces, "remove_image" clears, otherwise keep.
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('events', 'public');
        } elseif ($request->has('remove_image') && $event->image) {
            $imagePath = false;
        }
        unset($validated['image']);
        $oldImage = $event->image;

        try {
            $result = app(SaveEvent::class)->update(
                $event,
                $validated,
                (array) $request->input('translations', []),
                $imagePath,
                $notifyAttendees,
                Auth::id()
            );
            $changes = $result['changes'];
            $notifiedCount = $result['notified'];

            if ($imagePath !== null && $oldImage) {
                Storage::disk('public')->delete($oldImage);
            }
        } catch (\Throwable $exception) {
            Log::error('Event update failed', [
                'event_id' => $event->id,
                'user_id' => Auth::id(),
                'notify_attendees' => $notifyAttendees,
                'error' => $exception->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'Event update failed. Please try again.');
        }

        activity()
            ->causedBy(Auth::user())
            ->performedOn($event)
            ->withProperties([
                'title' => $event->title,
                'notify_attendees' => $notifyAttendees,
                'changed_fields' => $changes['changed_fields'],
                'notified_attendees_count' => $notifiedCount,
            ])
            ->log('Updated event');

        if ($notifyAttendees && empty($changes['changed_fields'])) {
            return orgRedirect('admin.events.index')->with(
                'success',
                'Event updated successfully. No attendee-facing changes were detected, so no update emails were sent.'
            );
        }

        if ($notifyAttendees) {
            return orgRedirect('admin.events.index')->with(
                'success',
                "Event updated successfully. Update emails sent to {$notifiedCount} attendee(s)."
            );
        }

        return orgRedirect('admin.events.index')->with('success', 'Event updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Event $event)
    {
        $eventTitle = $event->title;
        $eventId = $event->id;

        $event->delete();

        activity()
            ->causedBy(Auth::user())
            ->withProperties(['title' => $eventTitle, 'event_id' => $eventId])
            ->log('Deleted event');

        return orgRedirect('admin.events.index')->with('success', 'Event deleted');
    }

    public function sendReminder(Request $request, $eventId)
    {
        $event = Event::with('seats')->findOrFail($eventId);
        $type = $request->input('type', '24hr') === '15min' ? '15min' : '24hr';

        if ($event->seats->isEmpty()) {
            return back()->with('error', 'No registered attendees for this event.');
        }

        $result = app(SendEventEmails::class)->reminders($event, $type);
        $sentCount = $result['sent'];
        $failedCount = $result['failed'];

        activity()
            ->causedBy(Auth::user())
            ->performedOn($event)
            ->withProperties(['type' => $type, 'sent' => $sentCount, 'failed' => $failedCount])
            ->log("Sent {$type} reminder emails manually");

        if ($failedCount > 0) {
            return back()->with('warning', "Sent {$sentCount} reminder(s), {$failedCount} failed.");
        }

        return back()->with('success', "Reminder emails sent successfully to {$sentCount} attendee(s).");
    }

    public function sendFeedback(Event $event)
    {
        app(SendEventEmails::class)->feedbackRequests($event);

        return redirect()->back()->with('success', 'Feedback emails sent to attendees.');
    }

    public function viewFeedbacks(Event $event)
    {
        $feedbacks = $event->feedbacks()->latest()->get();
        return view('admin.events.feedbacks', compact('event', 'feedbacks'));
    }

    public function viewClicks(Event $event, Request $request)
    {
        $filter = $request->get('filter', 'all');

        $logsQuery = EventClickLog::where('event_id', $event->id);
        $query = EventClick::where('event_id', $event->id);

        // Apply filters
        if ($filter === 'today') {
            $logsQuery->whereDate('created_at', Carbon::today());
            $query->whereDate('created_at', Carbon::today());
        } elseif ($filter === '7days') {
            $logsQuery->where('created_at', '>=', Carbon::now()->subDays(7));
            $query->where('created_at', '>=', Carbon::now()->subDays(7));
        } elseif ($filter === '30days') {
            $logsQuery->where('created_at', '>=', Carbon::now()->subDays(30));
            $query->where('created_at', '>=', Carbon::now()->subDays(30));
        }

        // Unique device_identifier for unique counts
        $uniqueClicks = $query->get()->unique('device_identifier');

        $mobileClicks = $uniqueClicks->where('device_type', 'Mobile')->count();
        $desktopClicks = $uniqueClicks->where('device_type', 'Desktop')->count();
        $allUniqueClicks = $uniqueClicks->count();

        // All clicks including revisits
        $allClicksWithRevisits = $logsQuery->count();

        return view('admin.events.clicks_report', compact(
            'event',
            'mobileClicks',
            'desktopClicks',
            'allUniqueClicks',
            'allClicksWithRevisits',
            'filter'
        ));
    }

    /**
     * Get available booking fields for dynamic form generation
     */
    public function getBookingFields()
    {
        $fields = [
            [
                'field' => 'name',
                'label' => 'Full Name',
                'description' => 'Attendee\'s full name (required)',
                'type' => 'text',
                'required' => true
            ],
            [
                'field' => 'email',
                'label' => 'Email Address',
                'description' => 'Attendee\'s email address (required)',
                'type' => 'email',
                'required' => true
            ],
            [
                'field' => 'phone',
                'label' => 'Phone Number',
                'description' => 'Contact phone number with country code',
                'type' => 'tel',
                'required' => false
            ],
            [
                'field' => 'job_title',
                'label' => 'Job Title',
                'description' => 'Attendee\'s current job title or position',
                'type' => 'text',
                'required' => false
            ],
            [
                'field' => 'organization',
                'label' => 'Organization',
                'description' => 'Company or organization name',
                'type' => 'text',
                'required' => false
            ],
            [
                'field' => 'location',
                'label' => 'Location',
                'description' => 'City, country, or region',
                'type' => 'text',
                'required' => false
            ],
            [
                'field' => 'industry',
                'label' => 'Industry',
                'description' => 'Industry sector or field of work',
                'type' => 'text',
                'required' => false
            ],
            [
                'field' => 'expectations',
                'label' => 'Expectations',
                'description' => 'What do you hope to gain from this event?',
                'type' => 'textarea',
                'required' => false
            ],
            [
                'field' => 'referral_source',
                'label' => 'How did you hear about us?',
                'description' => 'Referral source or discovery method',
                'type' => 'text',
                'required' => false
            ]
        ];

        return response()->json($fields);
    }
}
