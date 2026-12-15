<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactFormMail extends Mailable
{
    use Queueable, SerializesModels;

    public $data;

    /**
     * Create a new message instance.
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    public function build()
    {
        return $this->subject('New Contact Form Submission')
            ->view('emails.contact-owner');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = 'New contact form submission from ' . ($this->data['name'] ?? 'a visitor');

        if (($this->data['notification'] ?? null) === 'discovery_request') {
            $subject = 'Discovery call requested by ' . ($this->data['name'] ?? 'a visitor');
        }

        if (!empty($this->data['not_saved'])) {
            $subject = '⚠ NOT SAVED, please follow up: ' . $subject;
        }

        return new Envelope(subject: $subject);
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
