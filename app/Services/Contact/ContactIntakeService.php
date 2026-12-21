<?php

namespace App\Services\Contact;

use App\Mail\ContactFormMail;
use App\Mail\ThankYouMail;
use App\Models\ContactSubmission;
use App\Models\Lead;
use App\Services\AdminNotificationService;
use App\Services\GoogleCalendarService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * What happens to a contact enquiry once it is saved, shared by the contact form
 * and by bookings made from the Readiness Assessment.
 */
class ContactIntakeService
{
    /** Validation for a date and time picked on the scheduling page. */
    public static function slotRules(bool $allowToday = true): array
    {
        return [
            // Paid consultations are booked from tomorrow onwards (ConsultationController::scheduleSession).
            'session_date' => 'required|date_format:Y-m-d|' . ($allowToday ? 'after_or_equal' : 'after') . ':today|before_or_equal:' . now()->addMonths(6)->format('Y-m-d'),
            'session_time' => 'required|date_format:H:i',
            // The scheduling page sends the IANA zone "Africa/Lagos" for WAT.
            'timezone' => ['required', Rule::in(['GMT', 'UTC', 'WAT', 'Africa/Lagos'])],
        ];
    }

    public function notifyEmail(): string
    {
        // An empty CONTACT_NOTIFY_EMAIL= line must never blank out the office address.
        return (string) (config('contact.notify_email') ?: 'contact@p23africa.com');
    }

    /** Admin notification, CRM lead, and the office + thank-you emails for a new enquiry. */
    public function afterSave(ContactSubmission $submission): void
    {
        try {
            AdminNotificationService::notifyNewContactForm($submission);
        } catch (\Throwable $notifyError) {
            Log::warning('Failed to notify admins of contact submission', [
                'submission_id' => $submission->id,
                'error' => $notifyError->getMessage(),
            ]);
        }

        try {
            $lead = Lead::createFromContactSubmission($submission);
            AdminNotificationService::notifyNewLead($lead);
        } catch (\Throwable $e) {
            Log::error('Failed to create lead from contact submission', [
                'submission_id' => $submission->id,
                'error' => $e->getMessage(),
            ]);
        }

        $this->sendSubmissionEmails($submission);
    }

    public function sendSubmissionEmails(ContactSubmission $submission): void
    {
        try {
            // Check if emails have already been sent for this submission
            if ($submission->email_sent_at) {
                Log::info('Emails already sent for this submission', [
                    'submission_id' => $submission->id,
                    'email' => $submission->email,
                    'email_sent_at' => $submission->email_sent_at,
                ]);

                return;
            }

            $submissionData = $submission->toArray();

            Mail::to($this->notifyEmail())->send(new ContactFormMail($submissionData));

            if ($submission->email) {
                Mail::to($submission->email)->send(
                    (new ThankYouMail($submissionData))->locale($submission->locale ?: 'en')
                );
            }

            // Only mark sent after SMTP succeeds; update solely this column so
            // in-memory project_details never block delivery on older schemas.
            ContactSubmission::whereKey($submission->id)->update(['email_sent_at' => now()]);
            $submission->email_sent_at = now();

            Log::info('Submission emails sent successfully', [
                'submission_id' => $submission->id,
                'email' => $submission->email,
            ]);
        } catch (\Exception $mailException) {
            Log::error('Failed to send submission emails', [
                'error' => $mailException->getMessage(),
                'submission_id' => $submission->id,
                'email' => $submission->email,
            ]);
        }
    }

    /**
     * Store the visitor's chosen discovery call time, put it on the P23 calendar and tell the office.
     *
     * @param  array{session_date: string, session_time: string, timezone: string}  $slot
     * @return array the stored discovery_request
     */
    public function recordDiscoveryRequest(ContactSubmission $submission, array $slot): array
    {
        $details = is_array($submission->project_details) ? $submission->project_details : [];
        $details['discovery_request'] = [
            'preferred_date' => $slot['session_date'],
            'preferred_time' => $slot['session_time'],
            'timezone' => $slot['timezone'],
            'requested_at' => now()->toIso8601String(),
        ];
        $details['discovery_request'] += $this->bookDiscoveryCall($submission, $slot);
        $submission->project_details = $details;
        if ($submission->exists) {
            try {
                $submission->update(['project_details' => $details]);
            } catch (\Throwable $e) {
                Log::warning('Could not persist discovery_request to DB', ['error' => $e->getMessage()]);
            }
        }

        // Separate attempts: a dashboard notification problem must never stop the office email.
        if ($submission->exists) {
            try {
                AdminNotificationService::notifyNewContactForm($submission);
            } catch (\Throwable $exception) {
                Log::error('Discovery request dashboard notification failed', ['submission_id' => $submission->id, 'error' => $exception->getMessage()]);
            }
        }
        try {
            Mail::to($this->notifyEmail())->send(new ContactFormMail(array_merge($submission->toArray(), ['notification' => 'discovery_request'])));
        } catch (\Throwable $exception) {
            Log::error('Discovery request notification failed', ['submission_id' => $submission->id, 'error' => $exception->getMessage()]);
        }

        return $details['discovery_request'];
    }

    /**
     * Put the discovery call on the P23 calendar with a Google Meet link. Google emails the invite to the
     * visitor, which is what the confirmation modal promises. A calendar failure never loses the request:
     * it is still stored and the team is notified to follow up by hand.
     */
    private function bookDiscoveryCall(ContactSubmission $submission, array $slot): array
    {
        try {
            $timezone = $slot['timezone'] === 'WAT' ? 'Africa/Lagos' : $slot['timezone'];
            $start = Carbon::createFromFormat('Y-m-d H:i', $slot['session_date'] . ' ' . $slot['session_time'], $timezone);
            $end = $start->copy()->addMinutes((int) config('contact.discovery_call_minutes', 30));
            $description = "Discovery call\n\n"
                . "Name: {$submission->name}\n"
                . "Company: {$submission->company_name}\n"
                . "Email: {$submission->email}\n"
                . "Phone: {$submission->phone}\n\n"
                . "Project:\n{$submission->message}\n\n"
                . 'This call will be held on Google Meet.';

            $result = app(GoogleCalendarService::class)->createEvent(
                'P23 Africa Discovery Call',
                $description,
                $start->toIso8601String(),
                $end->toIso8601String(),
                $timezone,
                [config('contact.calendar_guest_email') ?: config('services.admin.email', 'contact@p23africa.com'), $submission->email]
            );

            if (! empty($result['success'])) {
                return [
                    'status' => 'scheduled',
                    'google_calendar_event_id' => $result['event_id'] ?? null,
                    'meet_link' => $result['meet_link'] ?? null,
                    'calendar_html_link' => $result['html_link'] ?? null,
                ];
            }

            Log::warning('Discovery call calendar event not created', ['submission_id' => $submission->id, 'error' => $result['error'] ?? null]);
        } catch (\Throwable $exception) {
            Log::error('Discovery call calendar booking failed', ['submission_id' => $submission->id, 'error' => $exception->getMessage()]);
        }

        return ['status' => 'requested'];
    }
}
