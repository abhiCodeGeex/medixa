<?php

namespace App\Mail\Medixa;

use App\Models\Medixa\Patient;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * "Send to" on the owner's patient page: a link to this patient's profile. A user with access gets
 * the logged-in care link; anyone else ($public) gets the public scan link, which shows only the
 * sections ticked Public. $note is the owner's optional message (escaped in the view).
 */
class PatientProfileLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Patient $patient,
        public string $senderName,
        public string $url,
        public bool $public,
        public ?string $recipientName = null,
        public ?string $note = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->senderName} shared {$this->patient->full_name}'s profile with you");
    }

    public function content(): Content
    {
        return new Content(view: 'medixa.mail.patient-profile-link', with: [
            'patientName' => $this->patient->full_name,
        ]);
    }
}
