<?php

namespace App\Mail\Mavira;

use App\Models\Mavira\Invitation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Invitation to set a password for a new account: an owner account (made by the admin) or a user
 * of an owner (made by the owner, with a role). $existing = the person already had a Mavira Health login
 * and was added straight away; the email then just links to the login page.
 */
class InvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $kind,
        public User $account,
        public string $inviterName,
        public string $url,
        public bool $existing = false,
    ) {}

    public function isOwner(): bool
    {
        return $this->kind === Invitation::KIND_OWNER;
    }

    public function envelope(): Envelope
    {
        $brand = config('mavira.brand.name', 'Mavira Health');

        return new Envelope(subject: match (true) {
            $this->isOwner() && $this->existing => "Your {$brand} account is now an owner account",
            $this->isOwner() => "Your {$brand} owner account is ready: set your password",
            $this->existing => "{$this->inviterName} added you on {$brand}",
            default => "{$this->inviterName} invited you to {$brand}",
        });
    }

    public function content(): Content
    {
        $role = $this->account->care_role ? (string) config('mavira.roles.'.$this->account->care_role, $this->account->care_role) : null;

        return new Content(
            view: 'mavira.mail.invitation',
            with: [
                'isOwner' => $this->isOwner(),
                'roleLabel' => $role,
                'canEdit' => (bool) $this->account->can_edit,
                'days' => Invitation::VALID_DAYS,
            ],
        );
    }
}
