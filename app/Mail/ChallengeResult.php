<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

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
        $tierName = $this->data['tier_name'] ?? $this->data['label'] ?? 'Your Result';
        $pct = isset($this->data['percentage']) ? " ({$this->data['percentage']}%)" : '';

        return $this->subject("Your African Market Entry Readiness Result: {$tierName}{$pct}")
            ->view('emails.challenge_result')
            ->with(['data' => $this->data]);
    }

    public function attachments(): array
    {
        return [];
    }
}
