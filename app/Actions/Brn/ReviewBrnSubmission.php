<?php

namespace App\Actions\Brn;

use App\Mail\BrnApproved;
use App\Mail\BrnDeclined;
use App\Models\BrnSubmission;
use Illuminate\Support\Facades\Mail;

/**
 * Approve / decline a BRN (NOEL54) application.
 * Shared by the admin dashboard and the Marketing Engine bridge.
 */
class ReviewBrnSubmission
{
    public const TIERS = ['silver', 'gold', 'platinum'];

    public function approve(BrnSubmission $submission, string $tier): BrnSubmission
    {
        $submission->update([
            'status' => 'approved',
            'tier' => $tier,
        ]);

        return $submission;
    }

    public function decline(BrnSubmission $submission): BrnSubmission
    {
        $submission->update(['status' => 'declined']);

        return $submission;
    }

    public function sendApprovedEmail(BrnSubmission $submission): void
    {
        Mail::to($submission->email)->send(new BrnApproved($submission));
    }

    public function sendDeclinedEmail(BrnSubmission $submission): void
    {
        Mail::to($submission->email)->send(new BrnDeclined($submission));
    }
}
