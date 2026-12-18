<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Brn\ReviewBrnSubmission;
use App\Http\Controllers\Controller;
use App\Models\BrnSubmission;
use Illuminate\Http\Request;

class BrnController extends Controller
{
    public function adminView()
    {
        $submissions = BrnSubmission::latest()->paginate(20);
        return view('admin.brn.index', compact('submissions'));
    }

    public function approve(Request $request, $id, ReviewBrnSubmission $review)
    {
        $request->validate([
            'tier' => 'required|in:' . implode(',', ReviewBrnSubmission::TIERS),
        ]);

        $submission = $review->approve(BrnSubmission::findOrFail($id), $request->tier);
        $review->sendApprovedEmail($submission);

        // return back()->with('success', 'Approved and email sent.');
        return orgRedirect('admin.brn.index')->with('success', 'Approved as ' . ucfirst($request->tier) . ' member and email sent.');
    }

    public function decline($id, ReviewBrnSubmission $review)
    {
        $submission = $review->decline(BrnSubmission::findOrFail($id));
        $review->sendDeclinedEmail($submission);

        // return back()->with('error', 'Declined and email sent.');
        return orgRedirect('admin.brn.index')->with('error', 'Declined and email sent.');
    }

    public function show($id)
    {
        $submission = BrnSubmission::findOrFail($id);
        return view('admin.brn.show', compact('submission'));
    }

    public function destroy($id)
    {
        $submission = BrnSubmission::findOrFail($id);
        $submission->delete();

        // return back()->with('success', 'BRN application deleted successfully.');
        return orgRedirect('admin.brn.index')->with('success', 'BRN application deleted successfully.');
    }
}
