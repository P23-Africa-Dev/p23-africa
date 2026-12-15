<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactDailyDigestMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $digest
     */
    public function __construct(public array $digest)
    {
    }

    public function envelope(): Envelope
    {
        $count = (int) ($this->digest['totals']['incomplete'] ?? 0);

        $summary = match (true) {
            $count === 0 => 'none',
            $count === 1 => "1 person didn't finish",
            default => $count . " people didn't finish",
        };

        return new Envelope(
            subject: 'Incomplete enquiries for ' . ($this->digest['date_label'] ?? '') . ' (' . $summary . ')',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-daily-digest');
    }
}
