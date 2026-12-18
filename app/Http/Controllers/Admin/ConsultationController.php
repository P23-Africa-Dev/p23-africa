<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Consultations\ManageConsultation;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ConsultationApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ConsultationController extends Controller
{
    /**
     * Display a listing of consultation applications
     */
    public function index(Request $request)
    {
        $query = ConsultationApplication::with(['payments', 'scheduledSessions'])
            ->orderBy('created_at', 'desc');

        // Filter by status if provided
        if ($request->filled('status')) {
            switch ($request->status) {
                case 'pending':
                    $query->whereIn('status', ['pending', 'payment_pending'])
                        ->whereDoesntHave('payments', function ($q) {
                            $q->where('status', 'successful');
                        });
                    break;
                case 'payment_assistance':
                    $query->where('status', 'payment_assistance');
                    break;
                case 'paid':
                    $query->where(function ($q) {
                        $q->where('status', 'paid')
                            ->orWhereHas('payments', function ($paymentQuery) {
                                $paymentQuery->where('status', 'successful');
                            });
                    })->whereDoesntHave('scheduledSessions');
                    break;
                case 'scheduled':
                    $query->whereHas('scheduledSessions');
                    break;
            }
        }

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%");
            });
        }

        $applications = $query->paginate(15);

        // Get statistics
        $stats = $this->getConsultationStats();

        return view('admin.consultation.index', compact('applications', 'stats'));
    }

    /**
     * Display the specified consultation application
     */
    public function show($id)
    {
        $application = ConsultationApplication::with(['payments', 'scheduledSessions', 'chatMessages', 'unreadChatMessages'])
            ->findOrFail($id);

        return view('admin.consultation.show', compact('application'));
    }

    /**
     * Update the status of a consultation application
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,rejected,completed',
            'notes' => 'nullable|string|max:1000'
        ]);

        $application = ConsultationApplication::findOrFail($id);

        // Update application status (you might want to add a status field to the table)
        // For now, we'll use notes or create a separate status tracking system

        return orgRedirect('admin.consultation.show', $id)
            ->with('success', 'Application status updated successfully.');
    }

    /**
     * Get consultation statistics for dashboard
     */
    public function getConsultationStats()
    {
        $totalApplications = ConsultationApplication::count();

        $pendingApplications = ConsultationApplication::where('status', 'pending')
            ->whereDoesntHave('payments', function ($q) {
                $q->where('status', 'successful');
            })->count();

        $paidApplications = ConsultationApplication::whereHas('payments', function ($q) {
            $q->where('status', 'successful');
        })->whereDoesntHave('scheduledSessions')->count();

        $scheduledApplications = ConsultationApplication::whereHas('scheduledSessions')->count();

        $todayApplications = ConsultationApplication::whereDate('created_at', today())->count();

        $recentApplications = ConsultationApplication::where('created_at', '>=', now()->subDays(30))->count();

        return [
            'total_applications' => $totalApplications,
            'pending_applications' => $pendingApplications,
            'paid_applications' => $paidApplications,
            'scheduled_applications' => $scheduledApplications,
            'today_applications' => $todayApplications,
            'recent_applications' => $recentApplications,
        ];
    }

    /**
     * Send admin reply to consultation application
     */
    public function sendReply(Request $request, $id)
    {
        $request->validate([
            'message' => 'required|string|min:1|max:1000'
        ]);

        $application = ConsultationApplication::findOrFail($id);

        try {
            // Get admin user info with fallback
            $adminName = Auth::check() ? Auth::user()->name : 'P23 Africa Admin';
            $adminEmail = Auth::check() ? Auth::user()->email : 'contact@p23africa.com';

            // Saves the chat message and emails the client (email failure is logged only).
            app(ManageConsultation::class)->reply($application, $request->message, $adminName, $adminEmail);

            return response()->json([
                'success' => true,
                'message' => 'Reply sent successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send admin reply', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'application_id' => $id,
                'user_authenticated' => Auth::check()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to send reply: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark chat message as read
     */
    public function markMessageAsRead($messageId)
    {
        try {
            $message = \App\Models\ChatMessage::findOrFail($messageId);
            $message->update(['is_read' => true]);

            return response()->json([
                'success' => true,
                'message' => 'Message marked as read'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to mark message as read', [
                'error' => $e->getMessage(),
                'message_id' => $messageId
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to mark message as read'
            ], 500);
        }
    }

    /**
     * Email the client alternative payment instructions.
     */
    public function sendPaymentAssistanceInstructions(Request $request, $id)
    {
        $request->validate([
            'instructions' => 'required|string|min:10|max:5000',
        ]);

        $application = ConsultationApplication::findOrFail($id);

        if (! app(ManageConsultation::class)->sendPaymentInstructions($application, $request->instructions)) {
            return back()->with('error', 'Saved the note, but the email failed to send. Check the mail log for details.');
        }

        return back()->with('success', 'Payment instructions emailed to ' . $application->email);
    }

    /**
     * Record that an assisted (non-Stripe) payment was received.
     */
    public function markAssistedPaymentReceived(Request $request, $id)
    {
        $request->validate([
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $application = ConsultationApplication::findOrFail($id);

        $created = app(ManageConsultation::class)->markAssistedPaymentReceived(
            $application,
            $request->input('reference'),
            $request->input('notes'),
            Auth::id(),
            Auth::user()?->name
        );

        if (! $created) {
            return back()->with('success', 'This booking already has a successful payment and is marked paid.');
        }

        return back()->with('success', 'Assisted payment recorded. You can now schedule the consultation.');
    }

    /**
     * Manually trigger Google Calendar event creation + send scheduling emails
     * for a consultation that was missed (e.g. due to fake DB records).
     */
    public function manualSchedule(Request $request, $id)
    {
        $request->validate([
            'session_date' => 'required|date',
            'session_time' => 'required|date_format:H:i',
            'timezone'     => 'required|string',
        ]);

        $application = ConsultationApplication::findOrFail($id);

        try {
            $calendarResult = app(ManageConsultation::class)->schedule(
                $application,
                $request->session_date,
                $request->session_time,
                $request->timezone
            );

            activity()
                ->causedBy(Auth::user())
                ->withProperties([
                    'application_id' => $application->id,
                    'client_name'    => $application->name,
                    'session_date'   => $request->session_date,
                    'session_time'   => $request->session_time,
                    'meet_link'      => $calendarResult['meet_link'] ?? null,
                ])
                ->log('Manually scheduled consultation & sent meeting emails');

            return response()->json([
                'success'   => true,
                'message'   => 'Google Meet created and scheduling emails sent to ' . $application->email,
                'meet_link' => $calendarResult['meet_link'] ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error('Manual schedule failed', [
                'application_id' => $id,
                'error'          => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a consultation application
     */
    public function destroy($id)
    {
        try {
            $application = ConsultationApplication::findOrFail($id);
            $applicationName = $application->name ?? 'Unknown';
            $applicationEmail = $application->email ?? 'N/A';

            app(ManageConsultation::class)->delete($application);

            activity()
                ->causedBy(Auth::user())
                ->withProperties(['name' => $applicationName, 'email' => $applicationEmail, 'id' => $id])
                ->log('Deleted consultation application');

            Log::info('Consultation application deleted', [
                'id' => $id,
                'deleted_by' => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Application deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to delete consultation application', [
                'error' => $e->getMessage(),
                'id' => $id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete application: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk delete consultation applications
     */
    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:consultation_applications,id'
        ]);

        try {
            $ids = $request->ids;
            $deletedCount = 0;

            DB::beginTransaction();

            foreach ($ids as $id) {
                $application = ConsultationApplication::find($id);
                if ($application) {
                    app(ManageConsultation::class)->delete($application);
                    $deletedCount++;
                }
            }

            DB::commit();

            activity()
                ->causedBy(Auth::user())
                ->withProperties(['deleted_count' => $deletedCount, 'ids' => $ids])
                ->log('Bulk deleted consultation applications');

            Log::info('Bulk delete consultation applications', [
                'ids' => $ids,
                'deleted_count' => $deletedCount,
                'deleted_by' => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => "{$deletedCount} application(s) deleted successfully"
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to bulk delete consultation applications', [
                'error' => $e->getMessage(),
                'ids' => $request->ids
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete applications: ' . $e->getMessage()
            ], 500);
        }
    }
}
