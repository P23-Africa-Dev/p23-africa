<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactDraft;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Contact forms that were started but not sent ("Incomplete enquiries").
 */
class ContactDraftController extends Controller
{
    public function index(Request $request)
    {
        // Anyone who sent the form later (e.g. from another device) is not incomplete.
        ContactDraft::markSubmittedByEmail();

        $status = $request->input('status', 'incomplete');
        $query = ContactDraft::query();

        match ($status) {
            'submitted' => $query->where('status', ContactDraft::STATUS_SUBMITTED),
            'followed_up' => $query->incomplete()->whereNotNull('followed_up_at'),
            'all' => null,
            default => $query->incomplete()->whereNull('followed_up_at'),
        };

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        match ($request->input('reached')) {
            '2' => $query->whereNull('send_attempted_at')->where('reached_step', 2),
            '3' => $query->whereNull('send_attempted_at')->where('reached_step', 3),
            'send' => $query->whereNotNull('send_attempted_at'),
            default => null,
        };

        if ($from = $this->date($request->input('date_from'))) {
            $query->where('last_activity_at', '>=', $from->startOfDay());
        }
        if ($to = $this->date($request->input('date_to'))) {
            $query->where('last_activity_at', '<=', $to->endOfDay());
        }

        $drafts = $query->orderByDesc('last_activity_at')->paginate(25)->withQueryString();

        $stats = [
            'incomplete_7' => ContactDraft::incomplete()->where('last_activity_at', '>=', now()->subDays(7))->count(),
            'open' => ContactDraft::incomplete()->whereNull('followed_up_at')->count(),
            'followed_up' => ContactDraft::incomplete()->whereNotNull('followed_up_at')->count(),
            'submitted' => ContactDraft::where('status', ContactDraft::STATUS_SUBMITTED)->count(),
        ];

        return view('admin.contact.drafts.index', compact('drafts', 'stats', 'status'));
    }

    public function show(ContactDraft $draft)
    {
        $draft->closeIfSubmittedByEmail();
        $draft->load(['submission', 'followedUpBy']);

        return view('admin.contact.drafts.show', compact('draft'));
    }

    public function followUp(Request $request, ContactDraft $draft)
    {
        $done = $request->boolean('done', true);

        $draft->forceFill([
            'followed_up_at' => $done ? now() : null,
            'followed_up_by' => $done ? Auth::id() : null,
        ])->save();

        return back()->with('success', $done ? 'Marked as followed up.' : 'Marked as not followed up.');
    }

    public function destroy(ContactDraft $draft)
    {
        if (!Auth::user()?->hasRole('admin')) {
            abort(403, 'Only admins can delete incomplete enquiries.');
        }

        $draft->delete();

        return redirect()->to(orgRoute('admin.contact.drafts.index'))->with('success', 'Incomplete enquiry deleted.');
    }

    private function date(?string $value): ?Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
