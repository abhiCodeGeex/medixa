<?php

namespace App\Mail\Mavira;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Message sent from the Mavira Health "Contact us" page to the Mavira Health inbox.
 */
class ContactMessageMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public ?string $organisation,
        public string $body,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->senderEmail, $this->senderName)],
            subject: 'Mavira Health enquiry from '.$this->senderName,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mavira.mail.contact');
    }
}
