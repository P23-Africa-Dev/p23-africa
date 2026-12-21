<?php

namespace App\Http\Controllers;

use App\Helpers\ClickTracker;
use App\Models\ContactSubmission;
use App\Models\QuizSubmission;
use App\Services\Contact\ContactIntakeService;
use App\Services\Contact\QuizContactMapper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * "Book a call" from the Readiness Assessment scorecard and result email.
 *
 * The quiz taker already gave their details, so they land straight on the
 * discovery-call calendar. Nothing is stored when the page is opened (email
 * scanners open links on their own); the enquiry is created only when they
 * pick a time, and then goes through exactly what the contact form does.
 */
class QuizBookingController extends Controller
{
    public function show(string $token)
    {
        $quiz = $this->findQuiz($token);
        if (! $quiz) {
            return redirect()->to(locale_route('contact'));
        }

        ClickTracker::track('Quiz_Booking_Page');

        if ($booked = $quiz->bookedCall()) {
            return view('quiz-booking-booked', [
                'quiz' => $quiz,
                'booked' => $booked,
            ]);
        }

        return view('consultation.schedule-consultation', [
            'application' => null,
            'scheduleMode' => 'discovery',
            'scheduleTitle' => __('contact.flow.discovery_title'),
            'scheduleBody' => __('contact.flow.quiz_booking_body', [
                'name' => $this->firstName($quiz->full_name),
                'company' => $quiz->company_name,
            ]),
            'scheduleAction' => locale_route('quiz.book.store', ['token' => $quiz->booking_token]),
            'confirmTitle' => __('contact.flow.discovery_confirmed'),
            'confirmBody' => __('contact.flow.discovery_confirmed_body'),
            'contactEmail' => $quiz->email,
        ]);
    }

    public function store(Request $request, string $token): JsonResponse
    {
        $quiz = $this->findQuiz($token);
        if (! $quiz) {
            return response()->json(['success' => false, 'message' => __('consultation.try_again')], 404);
        }

        $slot = $request->validate(ContactIntakeService::slotRules());
        $intake = app(ContactIntakeService::class);

        // One enquiry per assessment: a double click or retry never books twice.
        [$contact, $isNew] = DB::transaction(function () use ($quiz, $request) {
            $locked = QuizSubmission::whereKey($quiz->id)->lockForUpdate()->first();
            $existing = $locked?->contact_submission_id ? ContactSubmission::find($locked->contact_submission_id) : null;
            if ($existing) {
                return [$existing, false];
            }

            $attributes = app(QuizContactMapper::class)->attributes($quiz, $request->ip(), $request->userAgent());
            try {
                $contact = DB::transaction(fn () => ContactSubmission::create($attributes));
            } catch (\Throwable $createError) {
                // Same fallback as the contact form, for hosts where optional columns are not migrated yet.
                Log::warning('Quiz booking: full contact insert failed, retrying with base columns', ['error' => $createError->getMessage()]);
                $contact = ContactSubmission::create(collect($attributes)->except(['project_details', 'locale'])->all());
                $contact->project_details = $attributes['project_details'];
                $contact->locale = $attributes['locale'];
            }
            QuizSubmission::whereKey($quiz->id)->update(['contact_submission_id' => $contact->id]);

            return [$contact, true];
        });

        if ($isNew) {
            // Same as a new contact form enquiry: dashboard notification, CRM lead, office + thank-you emails.
            $intake->afterSave($contact);
        }

        $details = is_array($contact->project_details) ? $contact->project_details : [];
        if (empty($details['discovery_request'])) {
            $intake->recordDiscoveryRequest($contact, $slot);
        } else {
            Log::info('Quiz booking already made; not booking again', [
                'quiz_submission_id' => $quiz->id,
                'contact_submission_id' => $contact->id,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => __('contact.flow.discovery_confirmed_body'),
            'user_email' => $contact->email,
        ]);
    }

    private function findQuiz(string $token): ?QuizSubmission
    {
        return QuizSubmission::with('contactSubmission')->where('booking_token', $token)->first();
    }

    private function firstName(?string $fullName): string
    {
        $first = strtok(trim((string) $fullName), ' ');

        return $first !== false && $first !== '' ? $first : (string) $fullName;
    }
}
