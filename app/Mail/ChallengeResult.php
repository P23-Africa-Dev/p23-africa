<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * The visitor's own readiness scorecard, in the language they took the assessment in
 * (sent with ->locale(), so __() in the subject and the view use that language).
 */
class ChallengeResult extends Mailable
{
    use Queueable, SerializesModels;

    public array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function build()
    {
        return $this->subject(__('quiz_assessment.email.subject', [
            'tier' => $this->data['tier']['name'] ?? $this->data['tier_name'] ?? '',
            'pct' => $this->data['percentage'] ?? 0,
        ]))
            ->view('emails.challenge_result')
            ->with(['data' => $this->data]);
    }

    public function attachments(): array
    {
        return [];
    }
}
