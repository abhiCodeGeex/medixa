<?php

namespace App\Mail\Medixa;

use App\Models\Medixa\Organisation;
use App\Models\Medixa\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Invitation to a participant profile, or (when $organisation is given and $participant is null)
 * to join an organisation's team. $granted = true when the person already had an account and
 * was given access / added straight away; otherwise the email carries the accept link.
 */
class InvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ?Participant $participant,
        public int $level,
        public string $inviterName,
        public string $url,
        public bool $granted = false,
        public ?Organisation $organisation = null,
    ) {}

    public static function forTeam(Organisation $organisation, int $level, string $inviterName, string $url, bool $granted = false): self
    {
        return new self(null, $level, $inviterName, $url, $granted, $organisation);
    }

    public function isTeam(): bool
    {
        return $this->participant === null && $this->organisation !== null;
    }

    public function levelLabel(): string
    {
        return (string) config('medixa.levels.'.$this->level, 'Level '.$this->level);
    }

    public function envelope(): Envelope
    {
        $brand = config('medixa.brand.name', 'Medixa');

        if ($this->isTeam()) {
            return new Envelope(
                subject: $this->granted
                    ? "You've been added to {$this->organisation->name} on {$brand}"
                    : "You're invited to join {$this->organisation->name} on {$brand}",
            );
        }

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
            with: ['levelLabel' => $this->levelLabel(), 'isTeam' => $this->isTeam()],
        );
    }
}
