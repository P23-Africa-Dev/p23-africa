<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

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
        $company = $this->data['company_name'] ?? $this->data['name'] ?? 'New Lead';
        $tier = $this->data['tier_name'] ?? $this->data['label'] ?? 'Assessment';

        return $this->subject("New Market Entry Readiness Assessment: {$company} ({$tier})")
            ->view('emails.challenge-submission')
            ->with(['data' => $this->data]);
    }

    public function attachments(): array
    {
        return [];
    }
}
