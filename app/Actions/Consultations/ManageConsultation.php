<?php

namespace App\Actions\Consultations;

use App\Mail\ConsultationAdminReply;
use App\Mail\ConsultationScheduledMail;
use App\Mail\ConsultationScheduledNotificationMail;
use App\Mail\PaymentAssistanceInstructionsMail;
use App\Models\ChatMessage;
use App\Models\ConsultationApplication;
use App\Models\Payment;
use App\Models\ScheduledSession;
use App\Services\GoogleCalendarService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Consultation admin actions, shared by the admin dashboard and the
 * Marketing Engine bridge (same emails, same records, same rules).
 */
class ManageConsultation
{
    public const ASSISTED_AMOUNT = 75.00;

    public const ASSISTED_CURRENCY = 'GBP';

    /**
     * Admin chat reply + email to the client. Email failure does not undo the message.
     *
     * @return array{message: ChatMessage, email_sent: bool}
     */
    public function reply(ConsultationApplication $application, string $message, string $adminName, string $adminEmail): array
    {
        $chatMessage = ChatMessage::create([
            'consultation_application_id' => $application->id,
            'sender_name' => $adminName,
            'sender_email' => $adminEmail,
            'message' => $message,
            'sender_type' => 'admin',
            'is_read' => true,
            'sent_at' => now(),
        ]);

        $sent = true;
        try {
            Mail::to($application->email)->send(new ConsultationAdminReply($chatMessage));
        } catch (\Throwable $e) {
            $sent = false;
            Log::error('Failed to send admin reply email', ['error' => $e->getMessage(), 'application_id' => $application->id]);
        }

        return ['message' => $chatMessage, 'email_sent' => $sent];
    }

    public function markMessageRead(ChatMessage $message): ChatMessage
    {
        $message->update(['is_read' => true]);

        return $message;
    }

    /**
     * Saves the note (always) and emails the instructions; returns whether the email went out.
     */
    public function sendPaymentInstructions(ConsultationApplication $application, string $instructions): bool
    {
        $application->update([
            'payment_assistance_admin_note' => $instructions,
            'status' => $application->status === 'paid' ? $application->status : 'payment_assistance',
        ]);

        try {
            Mail::to($application->email)->send(new PaymentAssistanceInstructionsMail(
                $application->fresh(),
                $instructions,
                self::ASSISTED_AMOUNT,
                self::ASSISTED_CURRENCY
            ));

            return true;
        } catch (\Throwable $e) {
            Log::error('Failed to send payment assistance instructions email', [
                'application_id' => $application->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Record an assisted (non-Stripe) payment. Returns false when a successful
     * payment already existed (the booking is just marked paid).
     */
    public function markAssistedPaymentReceived(ConsultationApplication $application, ?string $reference, ?string $notes, ?int $recordedBy, ?string $recordedByName): bool
    {
        if ($application->payments()->where('status', 'successful')->exists()) {
            $application->update(['status' => 'paid']);

            return false;
        }

        Payment::create([
            'consultation_application_id' => $application->id,
            'payment_method' => 'assisted',
            'payment_reference' => $reference ?: ('ASSISTED_'.Str::upper(Str::random(10))),
            'amount' => self::ASSISTED_AMOUNT,
            'currency' => self::ASSISTED_CURRENCY,
            'status' => 'successful',
            'paid_at' => now(),
            'payment_data' => [
                'source' => 'admin_assisted',
                'notes' => $notes,
                'recorded_by' => $recordedBy,
                'recorded_by_name' => $recordedByName,
            ],
        ]);

        $application->update(['status' => 'paid']);

        return true;
    }

    /**
     * Create the Google Meet, save the session and send the scheduling emails.
     *
     * @return array{session: ScheduledSession, meet_link: ?string, client_email_sent: bool, admin_email_sent: bool}
     */
    public function schedule(ConsultationApplication $application, string $date, string $time, string $timezone, ?GoogleCalendarService $calendar = null): array
    {
        $sessionDateTime = Carbon::createFromFormat('Y-m-d H:i', $date.' '.$time, $timezone);
        $startDateTime = $sessionDateTime->toIso8601String();
        $endDateTime = $sessionDateTime->copy()->addMinutes(90)->toIso8601String();

        $calendar ??= app(GoogleCalendarService::class);
        $adminEmail = config('services.admin.email', 'contact@p23africa.com');

        $summary = 'P23 Africa Consultation';
        $description = "90-minute consultation session\n\n"
            ."Client: {$application->name}\n"
            ."Company: {$application->company}\n"
            ."Industry: {$application->industry}\n"
            ."Email: {$application->email}\n"
            ."Phone: {$application->phone}\n\n"
            ."Business Description:\n{$application->business_description}\n\n"
            .'This consultation will be conducted via Google Meet.';

        $result = $calendar->createEvent($summary, $description, $startDateTime, $endDateTime, $timezone, [$adminEmail, $application->email]);

        if (! ($result['success'] ?? false)) {
            throw new RuntimeException('Google Calendar event creation failed: '.($result['error'] ?? 'Unknown error'));
        }

        $session = ScheduledSession::updateOrCreate(
            ['consultation_application_id' => $application->id],
            [
                'session_date' => $date,
                'session_time' => $time,
                'timezone' => $timezone,
                'meet_link' => $result['meet_link'] ?? '',
                'google_calendar_event_id' => $result['event_id'] ?? null,
                'google_meet_link' => $result['meet_link'] ?? null,
                'calendar_html_link' => $result['html_link'] ?? null,
                'status' => 'scheduled',
            ]
        );

        $application->update(['status' => 'scheduled']);

        $ics = $calendar->generateIcsFile($summary, $description, $startDateTime, $endDateTime, $result['meet_link'] ?? 'Google Meet', $adminEmail, $application->email);

        $emailData = (object) [
            'id' => $session->id,
            'name' => $application->name,
            'email' => $application->email,
            'phone' => $application->phone,
            'company' => $application->company,
            'consultation_type' => $application->industry ?? 'Business Consultation',
            'consultation_date' => $sessionDateTime,
            'google_meet_link' => $result['meet_link'] ?? null,
            'calendar_html_link' => $result['html_link'] ?? null,
            'message' => $application->business_description ?? null,
            'created_at' => $session->created_at,
        ];

        $clientSent = true;
        try {
            Mail::to($application->email)->send(new ConsultationScheduledMail($emailData, $ics));
        } catch (\Throwable $e) {
            $clientSent = false;
            Log::error('Manual schedule: client email failed', ['error' => $e->getMessage()]);
        }

        $adminSent = true;
        try {
            Mail::to($adminEmail)->send(new ConsultationScheduledNotificationMail($emailData));
        } catch (\Throwable $e) {
            $adminSent = false;
            Log::error('Manual schedule: admin email failed', ['error' => $e->getMessage()]);
        }

        return [
            'session' => $session,
            'meet_link' => $result['meet_link'] ?? null,
            'client_email_sent' => $clientSent,
            'admin_email_sent' => $adminSent,
        ];
    }

    /**
     * Delete an application with its payments, sessions and chat (per model,
     * so observers — and the Marketing Engine mirror — see every deletion).
     */
    public function delete(ConsultationApplication $application): void
    {
        foreach ([$application->payments()->get(), $application->scheduledSessions()->get(), $application->chatMessages()->get()] as $children) {
            $children->each->delete();
        }

        $application->delete();
    }
}
