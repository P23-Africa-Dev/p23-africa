<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * New readiness assessment lead, to the team (config quiz_assessment.notify_email). Always in English.
 */
class ChallengeSubmission extends Mailable
{
    use Queueable, SerializesModels;

    public array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function build()
    {
        $company = $this->data['company_name'] ?? $this->data['full_name'] ?? 'New lead';
        $tier = $this->data['tier_name'] ?? 'Assessment';
        $prefix = ($this->data['saved'] ?? true) ? '' : '[NOT SAVED] ';

        $mail = $this->subject("{$prefix}New Market Entry Readiness Assessment: {$company} ({$tier}, {$this->data['percentage']}%)")
            ->view('emails.challenge-submission')
            ->with(['data' => $this->data]);

        if (! empty($this->data['email'])) {
            $mail->replyTo($this->data['email'], $this->data['full_name'] ?? null);
        }

        return $mail;
    }

    public function attachments(): array
    {
        return [];
    }
}
