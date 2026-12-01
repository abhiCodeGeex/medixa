<?php

namespace App\Services\Medixa;

use App\Mail\Medixa\InvitationMail;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\Organisation;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

/**
 * Invites from the admin panel, by email, for people who may not have an account yet.
 * Same outcome as the care app's invite forms: an existing account gets access straight away
 * (and an email), anyone else gets the usual invitation link to create an account and accept.
 */
class AdminInviter
{
    public function __construct(private readonly SectionPermissions $perms) {}

    /** @return string message for the admin */
    public function toParticipant(Participant $participant, string $email, int $level, User $admin): string
    {
        $email = $this->normalise($email, $level);
        $existing = $this->userByEmail($email);

        if ($existing && ParticipantAccess::query()->where('participant_id', $participant->id)->where('user_id', $existing->id)->exists()) {
            throw new InvalidArgumentException('That person already has access. Change their level in the list instead.');
        }

        if ($existing) {
            ParticipantAccess::query()->create([
                'participant_id' => $participant->id, 'user_id' => $existing->id, 'level' => $level, 'granted_by' => $admin->id,
            ]);
            $this->perms->forget();
            $url = Route::has('medixa.participants.show') ? route('medixa.participants.show', $participant) : url('/care');
            Mail::to($existing->email)->send(new InvitationMail($participant, $level, (string) $admin->name, $url, true));
            app(AccessLogger::class)->log($participant, 'invite', null, 'admin', "{$email} granted level {$level} by admin (existing account)");

            return "{$existing->name} already had an account and now has access. We've emailed them.";
        }

        $participant->invitations()->whereNull('accepted_at')->whereRaw('LOWER(email) = ?', [$email])->delete();
        $invitation = Invitation::query()->create([
            'participant_id' => $participant->id, 'email' => $email, 'level' => $level, 'invited_by' => $admin->id,
        ]);
        Mail::to($email)->send(new InvitationMail($participant, $level, (string) $admin->name, route('medixa.invitations.show', $invitation->token)));
        app(AccessLogger::class)->log($participant, 'invite', null, 'admin', "{$email} invited at level {$level} by admin");

        return "Invitation sent to {$email}. They get access once they create an account and accept.";
    }

    /** @return string message for the admin */
    public function toOrganisation(Organisation $organisation, string $email, int $level, User $admin): string
    {
        $email = $this->normalise($email, $level);
        $existing = $this->userByEmail($email);

        if ($existing && $organisation->members()->where('user_id', $existing->id)->exists()) {
            throw new InvalidArgumentException('That person is already in the team. Change their level in the list instead.');
        }

        if ($existing) {
            $organisation->members()->create(['user_id' => $existing->id, 'level' => $level, 'added_by' => $admin->id]);
            $this->perms->forget();
            Mail::to($existing->email)->send(InvitationMail::forTeam($organisation, $level, (string) $admin->name, url('/care'), true));
            app(AccessLogger::class)->log(null, 'team_member_added', null, 'admin', "{$organisation->name}: {$email} added at level {$level} by admin (existing account)");

            return "{$existing->name} already had an account and is now in the team. We've emailed them.";
        }

        $organisation->invitations()->whereNull('participant_id')->whereNull('accepted_at')->whereRaw('LOWER(email) = ?', [$email])->delete();
        $invitation = Invitation::query()->create([
            'organisation_id' => $organisation->id, 'participant_id' => null, 'email' => $email, 'level' => $level, 'invited_by' => $admin->id,
        ]);
        Mail::to($email)->send(InvitationMail::forTeam($organisation, $level, (string) $admin->name, route('medixa.invitations.show', $invitation->token)));
        app(AccessLogger::class)->log(null, 'team_invite', null, 'admin', "{$organisation->name}: {$email} invited at level {$level} by admin");

        return "Invitation sent to {$email}. They join the team once they create an account and accept.";
    }

    private function normalise(string $email, int $level): string
    {
        if (! array_key_exists($level, (array) config('medixa.levels', []))) {
            throw new InvalidArgumentException('Choose a level.');
        }

        return strtolower(trim($email));
    }

    private function userByEmail(string $email): ?User
    {
        return User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
    }
}
