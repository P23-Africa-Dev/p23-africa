<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuizDraft;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Readiness assessments that were started but not finished ("Incomplete assessments").
 */
class QuizDraftController extends Controller
{
    public function index(Request $request)
    {
        // Anyone who finished later (e.g. from another device) is not incomplete.
        QuizDraft::markSubmittedByEmail();

        $status = $request->input('status', 'incomplete');
        $query = QuizDraft::query();

        match ($status) {
            'submitted' => $query->where('status', QuizDraft::STATUS_SUBMITTED),
            'followed_up' => $query->incomplete()->whereNotNull('followed_up_at'),
            'all' => null,
            default => $query->incomplete()->whereNull('followed_up_at'),
        };

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        match ($request->input('reached')) {
            'profile' => $query->whereNull('submit_attempted_at')->where('reached_step', '<=', 2),
            'middle' => $query->whereNull('submit_attempted_at')->whereBetween('reached_step', [3, 7]),
            'last' => $query->whereNull('submit_attempted_at')->where('reached_step', 8),
            'send' => $query->whereNotNull('submit_attempted_at'),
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
            'incomplete_7' => QuizDraft::incomplete()->where('last_activity_at', '>=', now()->subDays(7))->count(),
            'open' => QuizDraft::incomplete()->whereNull('followed_up_at')->count(),
            'followed_up' => QuizDraft::incomplete()->whereNotNull('followed_up_at')->count(),
            'submitted' => QuizDraft::where('status', QuizDraft::STATUS_SUBMITTED)->count(),
        ];

        return view('admin.quiz.drafts.index', compact('drafts', 'stats', 'status'));
    }

    public function show(QuizDraft $draft)
    {
        $draft->closeIfSubmittedByEmail();
        $draft->load(['submission', 'followedUpBy']);

        return view('admin.quiz.drafts.show', compact('draft'));
    }

    public function followUp(Request $request, QuizDraft $draft)
    {
        $done = $request->boolean('done', true);

        $draft->forceFill([
            'followed_up_at' => $done ? now() : null,
            'followed_up_by' => $done ? Auth::id() : null,
        ])->save();

        return back()->with('success', $done ? 'Marked as followed up.' : 'Marked as not followed up.');
    }

    public function destroy(QuizDraft $draft)
    {
        if (! Auth::user()?->hasRole('admin')) {
            abort(403, 'Only admins can delete incomplete assessments.');
        }

        $draft->delete();

        return redirect()->to(orgRoute('admin.quiz.drafts.index'))->with('success', 'Incomplete assessment deleted.');
    }

    private function date(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
