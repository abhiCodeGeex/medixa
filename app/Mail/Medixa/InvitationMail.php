<?php

namespace App\Mail\Medixa;

use App\Models\Medixa\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Invitation to a participant profile. $granted = true when the person already had an
 * account and was given access straight away ("you've been given access"); otherwise the
 * email carries the accept link for a pending invitation.
 */
class InvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Participant $participant,
        public int $level,
        public string $inviterName,
        public string $url,
        public bool $granted = false,
    ) {}

    public function levelLabel(): string
    {
        return (string) config('medixa.levels.'.$this->level, 'Level '.$this->level);
    }

    public function envelope(): Envelope
    {
        $brand = config('medixa.brand.name', 'Medixa');

        return new Envelope(
            subject: $this->granted
                ? "You've been given access to {$this->participant->full_name} on {$brand}"
                : "You're invited to {$this->participant->full_name}'s profile on {$brand}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'medixa.mail.invitation',
            with: ['levelLabel' => $this->levelLabel()],
        );
    }
}
