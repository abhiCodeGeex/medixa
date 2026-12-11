<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Mail\Medixa\InvitationMail;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\Roles;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Invite people to a participant, and the accept flow for the invitee. */
class InvitationController extends Controller
{
    public function store(Request $request, Participant $participant): RedirectResponse
    {
        $perms = app(SectionPermissions::class);
        abort_unless($perms->canManage($request->user(), $participant), 403, 'Only managers can invite people.');

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(Roles::ALL)],
            'can_edit' => ['nullable', 'boolean'],
        ]);
        $email = strtolower(trim($data['email']));
        $role = $data['role'];
        $canEdit = $role === Roles::MANAGER || $request->boolean('can_edit');
        $as = Roles::phrase($role, $canEdit);
        $inviter = $request->user();

        $existing = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($existing && $perms->hasAccess($existing, $participant)) {
            return back()->withInput()->withErrors(['email' => 'That person already has access. Change their role in the list instead.']);
        }

        if ($existing) {
            ParticipantAccess::query()->updateOrCreate(
                ['participant_id' => $participant->id, 'user_id' => $existing->id],
                ['role' => $role, 'can_edit' => $canEdit, 'granted_by' => $inviter->id],
            );
            $perms->forget();

            Mail::to($existing->email)->send(new InvitationMail($participant, $role, $canEdit, (string) $inviter->name, $this->participantUrl($participant), true));
            app(AccessLogger::class)->log($participant, 'invite', null, 'web', "{$email} added as {$as} (existing account)");

            return back()->with('status', "{$existing->name} already had an account and now has access. We've emailed them.");
        }

        // Replace any earlier unaccepted invitation for the same email.
        $participant->invitations()->whereNull('accepted_at')->whereRaw('LOWER(email) = ?', [$email])->delete();

        $invitation = Invitation::query()->create([
            'participant_id' => $participant->id,
            'email' => $email,
            'role' => $role,
            'can_edit' => $canEdit,
            'invited_by' => $inviter->id,
        ]);

        Mail::to($email)->send(new InvitationMail($participant, $role, $canEdit, (string) $inviter->name, route('medixa.invitations.show', $invitation->token)));
        app(AccessLogger::class)->log($participant, 'invite', null, 'web', "{$email} invited as {$as}");

        return back()->with('status', "Invitation sent to {$email}.");
    }

    public function destroy(Request $request, Participant $participant, Invitation $invitation): RedirectResponse
    {
        abort_unless(app(SectionPermissions::class)->canManage($request->user(), $participant), 403);
        abort_unless((int) $invitation->participant_id === (int) $participant->id, 404);

        $invitation->delete();

        return back()->with('status', "Invitation to {$invitation->email} cancelled.");
    }

    /** Public landing page from the email link. */
    public function show(Request $request, string $token): View|Response
    {
        [$invitation, $problem] = $this->find($token);
        if ($problem) {
            return $problem;
        }

        $user = $request->user();
        if (! $user) {
            // Come back here after logging in / registering.
            $request->session()->put('url.intended', route('medixa.invitations.show', $token));
        }

        return view('medixa.access.invitation', [
            'invitation' => $invitation,
            'participant' => $invitation->participant,
            'organisation' => $invitation->isTeamInvite() ? $invitation->organisation : null,
            'roleLabel' => Roles::phrase($invitation->role, (bool) $invitation->can_edit),
            'user' => $user,
            'emailMatches' => $user && strcasecmp((string) $user->email, (string) $invitation->email) === 0,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse|Response
    {
        [$invitation, $problem] = $this->find($token);
        if ($problem) {
            return $problem;
        }

        $user = $request->user();
        if (strcasecmp((string) $user->email, (string) $invitation->email) !== 0) {
            abort(403, "This invitation was sent to {$invitation->email}. Log in with that email address to accept it.");
        }

        if ($invitation->isTeamInvite()) {
            return $this->acceptTeam($invitation, $user);
        }

        $participant = $invitation->participant;
        $perms = app(SectionPermissions::class);

        $grant = ParticipantAccess::query()->firstOrNew(['participant_id' => $participant->id, 'user_id' => $user->id]);
        // Accepting never lowers a role (or Edit Profile) the user already holds.
        $grant->role = Roles::stronger($grant->exists ? $grant->role : null, $invitation->role) ?? Roles::FAMILY;
        $grant->can_edit = $grant->role === Roles::MANAGER || (bool) $grant->can_edit || (bool) $invitation->can_edit;
        $grant->granted_by ??= $invitation->invited_by;
        $grant->save();
        $invitation->update(['accepted_at' => now()]);
        $perms->forget();
        $this->markVerified($user);

        app(AccessLogger::class)->log($participant, 'invite_accepted', null, 'web', "{$user->email} accepted as ".$invitation->describe());

        return redirect($this->participantUrl($participant))->with('status', "You now have access to {$participant->full_name}.");
    }

    /** Team invitation: membership of the organisation (role applies to all its participants). */
    private function acceptTeam(Invitation $invitation, User $user): RedirectResponse
    {
        $organisation = $invitation->organisation;

        $member = OrganisationMember::query()->firstOrNew(['organisation_id' => $organisation->id, 'user_id' => $user->id]);
        // Accepting never lowers a role (or Edit Profile) the user already holds in the organisation.
        $member->role = Roles::stronger($member->exists ? $member->role : null, $invitation->role) ?? Roles::FAMILY;
        $member->can_edit = $member->role === Roles::MANAGER || (bool) $member->can_edit || (bool) $invitation->can_edit;
        $member->added_by ??= $invitation->invited_by;
        $member->save();

        $invitation->update(['accepted_at' => now()]);
        app(SectionPermissions::class)->forget();
        $this->markVerified($user);

        app(AccessLogger::class)->log(null, 'team_member_added', null, 'web',
            "{$organisation->name}: {$user->email} accepted as ".$invitation->describe());

        $url = Route::has('medixa.team.index') ? route('medixa.team.index') : url('/care');

        return redirect($url)->with('status', "You've joined {$organisation->name}.");
    }

    /** The invite link only ever went to this address, so following it proves the email. */
    private function markVerified(User $user): void
    {
        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
    }

    /** @return array{0: ?Invitation, 1: ?Response} */
    private function find(string $token): array
    {
        $invitation = Invitation::query()->with(['participant', 'organisation', 'inviter'])->where('token', $token)->first();

        $target = $invitation?->isTeamInvite() ? $invitation->organisation : $invitation?->participant;
        if (! $invitation || ! $target) {
            return [null, response()->view('medixa.access.invitation-invalid', [
                'heading' => 'Invitation not found',
                'message' => 'This invitation link is not valid. It may have been cancelled. Ask the person who invited you to send a new one.',
            ], 404)];
        }

        if ($invitation->accepted_at !== null) {
            return [null, response()->view('medixa.access.invitation-invalid', [
                'heading' => 'Invitation already used',
                'message' => 'This invitation has already been accepted. Log in to see the profile.',
            ], 410)];
        }

        if (! $invitation->isPending()) {
            return [null, response()->view('medixa.access.invitation-invalid', [
                'heading' => 'Invitation expired',
                'message' => 'This invitation has expired. Ask the person who invited you to send a new one.',
            ], 410)];
        }

        return [$invitation, null];
    }

    private function participantUrl(Participant $participant): string
    {
        return Route::has('medixa.participants.show') ? route('medixa.participants.show', $participant) : url('/care');
    }
}
