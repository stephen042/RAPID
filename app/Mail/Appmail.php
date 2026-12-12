<?php

namespace App\Mail;

use App\Support\EmailLanguage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class Appmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public $title,
        public $body,
        public $subject,
        public ?string $actionUrl = null,
        public ?string $actionText = null,
        ?string $locale = null,
        ?string $recipientEmail = null
    ) {
        $resolvedLocale = $locale ?: ($recipientEmail
            ? app(EmailLanguage::class)->forEmail($recipientEmail)
            : app(EmailLanguage::class)->default());

        $this->locale($resolvedLocale);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.appmail',
        );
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
