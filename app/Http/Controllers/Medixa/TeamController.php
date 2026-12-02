<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Mail\Medixa\InvitationMail;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\Organisation;
use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\Participant;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The provider organisation ("main site profile") and its team. Managers (owner or level >=
 * manage_level) invite staff once with a level; that level applies to every participant of the
 * organisation (SectionPermissions::levelFor takes the higher of a direct grant and this).
 */
class TeamController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $organisation = Organisation::currentFor($user);
        $levels = (array) config('medixa.levels', []);

        if (! $organisation) {
            if (! $this->canCreateOrganisation($user)) {
                return $this->notYetAManager();
            }
            $movable = $this->movableParticipants($user)->count();

            return view('medixa.team.create', compact('movable'));
        }

        $members = $organisation->members()->with('user')->orderByDesc('level')->orderBy('created_at')->get();
        $canManage = $organisation->isManagedBy($user);
        $invitations = $canManage
            ? $organisation->invitations()->with('inviter')->whereNull('participant_id')
                ->whereNull('accepted_at')->where('expires_at', '>', now())->latest()->get()
            : collect();
        $participantCount = $organisation->participants()->count();
        $myMembership = $members->firstWhere('user_id', $user->id);
        $isOwner = (int) $organisation->owner_user_id === (int) $user->id;

        return view('medixa.team.index', compact(
            'organisation', 'members', 'invitations', 'levels', 'canManage', 'participantCount', 'myMembership', 'isOwner',
        ));
    }

    /** Create the organisation; the creator becomes owner and level-4 member. */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (Organisation::currentFor($user)) {
            return redirect()->route('medixa.team.index')->withErrors(['name' => 'You already belong to an organisation.']);
        }
        if (! $this->canCreateOrganisation($user)) {
            return $this->notYetAManager();
        }

        $data = $request->validate($this->detailRules() + ['move_participants' => ['nullable', 'boolean']]);
        $move = ! empty($data['move_participants']);

        $organisation = DB::transaction(function () use ($user, $data, $move): Organisation {
            $organisation = Organisation::createFor($user, trim($data['name']));
            $organisation->update(['abn' => $data['abn'] ?? null, 'phone' => $data['phone'] ?? null]);

            if ($move) {
                $this->movableParticipants($user)->update(['organisation_id' => $organisation->id]);
            }

            return $organisation;
        });
        app(SectionPermissions::class)->forget();

        app(AccessLogger::class)->log(null, 'team_created', null, 'web',
            $organisation->name.($move ? ' (existing participants moved in)' : ''));

        return redirect()->route('medixa.team.index')->with('status', "{$organisation->name} is set up. Invite your team below.");
    }

    public function update(Request $request): RedirectResponse
    {
        $organisation = $this->managedOrganisation($request);
        $data = $request->validate($this->detailRules());

        $organisation->update(['name' => trim($data['name']), 'abn' => $data['abn'] ?? null, 'phone' => $data['phone'] ?? null]);

        return back()->with('status', 'Organisation details saved.');
    }

    /** Invite by email: an existing account is added straight away, otherwise an invitation is emailed. */
    public function invite(Request $request): RedirectResponse
    {
        $organisation = $this->managedOrganisation($request);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'level' => ['required', 'integer', Rule::in(array_keys((array) config('medixa.levels', [])))],
        ]);
        $email = strtolower(trim($data['email']));
        $level = (int) $data['level'];
        $inviter = $request->user();
        $levelLabel = (string) config('medixa.levels.'.$level, 'Level '.$level);

        $existing = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($existing && $organisation->members()->where('user_id', $existing->id)->exists()) {
            return back()->withInput()->withErrors(['email' => 'That person is already in the team. Change their level in the list instead.']);
        }

        if ($existing) {
            $organisation->members()->create(['user_id' => $existing->id, 'level' => $level, 'added_by' => $inviter->id]);
            app(SectionPermissions::class)->forget();

            Mail::to($existing->email)->send(InvitationMail::forTeam($organisation, $level, (string) $inviter->name, url('/care'), true));
            app(AccessLogger::class)->log(null, 'team_member_added', null, 'web', "{$organisation->name}: {$email} added at level {$level} (existing account)");

            return back()->with('status', "{$existing->name} already had an account and is now in the team as {$levelLabel}. We've emailed them.");
        }

        // Replace any earlier unaccepted team invitation for the same email.
        $organisation->invitations()->whereNull('participant_id')->whereNull('accepted_at')
            ->whereRaw('LOWER(email) = ?', [$email])->delete();

        $invitation = Invitation::query()->create([
            'organisation_id' => $organisation->id,
            'participant_id' => null,
            'email' => $email,
            'level' => $level,
            'invited_by' => $inviter->id,
        ]);

        Mail::to($email)->send(InvitationMail::forTeam($organisation, $level, (string) $inviter->name, route('medixa.invitations.show', $invitation->token)));
        app(AccessLogger::class)->log(null, 'team_invite', null, 'web', "{$organisation->name}: {$email} invited at level {$level}");

        return back()->with('status', "Invitation sent to {$email}.");
    }

    public function cancelInvitation(Request $request, Invitation $invitation): RedirectResponse
    {
        $organisation = $this->managedOrganisation($request);
        abort_unless((int) $invitation->organisation_id === (int) $organisation->id && $invitation->isTeamInvite(), 404);

        $invitation->delete();

        return back()->with('status', "Invitation to {$invitation->email} cancelled.");
    }

    public function updateMember(Request $request, OrganisationMember $member): RedirectResponse
    {
        $organisation = $this->managedOrganisation($request);
        abort_unless((int) $member->organisation_id === (int) $organisation->id, 404);

        $data = $request->validate([
            'level' => ['required', 'integer', Rule::in(array_keys((array) config('medixa.levels', [])))],
        ]);
        $newLevel = (int) $data['level'];
        $manageLevel = (int) config('medixa.manage_level', 4);

        // Nobody sets their own level: another manager must do it (use "Leave organisation" to go).
        if ((int) $member->user_id === (int) $request->user()->id) {
            return back()->withErrors(['level' => "You can't change your own level. Ask another level-{$manageLevel} member."]);
        }
        if ((int) $member->user_id === (int) $organisation->owner_user_id && $newLevel < $manageLevel) {
            return back()->withErrors(['level' => "The organisation's owner always keeps level {$manageLevel}."]);
        }
        if ($member->level >= $manageLevel && $newLevel < $manageLevel && $this->otherManagers($organisation, $member) === 0) {
            return back()->withErrors(['level' => "This is the only level-{$manageLevel} member. Give someone else level {$manageLevel} first."]);
        }

        $old = $member->level;
        $member->update(['level' => $newLevel]);
        app(SectionPermissions::class)->forget();

        app(AccessLogger::class)->log(null, 'team_member_changed', null, 'web',
            "{$organisation->name}: ".($member->user?->email ?? 'user #'.$member->user_id).": level {$old} -> {$newLevel}");

        return back()->with('status', 'Team level updated for '.($member->user?->name ?? 'user').'.');
    }

    public function removeMember(Request $request, OrganisationMember $member): RedirectResponse
    {
        $organisation = $this->managedOrganisation($request);
        abort_unless((int) $member->organisation_id === (int) $organisation->id, 404);

        if ((int) $member->user_id === (int) $request->user()->id) {
            return back()->withErrors(['member' => 'Use "Leave organisation" to remove yourself.']);
        }
        if ($error = $this->removalProblem($organisation, $member)) {
            return back()->withErrors(['member' => $error]);
        }

        $label = $member->user?->email ?? 'user #'.$member->user_id;
        $member->delete();
        app(SectionPermissions::class)->forget();

        app(AccessLogger::class)->log(null, 'team_member_removed', null, 'web', "{$organisation->name}: {$label} (level {$member->level})");

        return back()->with('status', "{$label} was removed from the team.");
    }

    /** A member leaves the organisation they work in (not the owner). */
    public function leave(Request $request): RedirectResponse
    {
        $user = $request->user();
        $organisation = Organisation::currentFor($user);
        $member = $organisation?->members()->where('user_id', $user->id)->first();
        abort_unless($member !== null, 404);

        if ($error = $this->removalProblem($organisation, $member)) {
            return back()->withErrors(['member' => $error]);
        }

        $member->delete();
        app(SectionPermissions::class)->forget();

        app(AccessLogger::class)->log(null, 'team_member_removed', null, 'web', "{$organisation->name}: {$user->email} left (level {$member->level})");

        return redirect()->route('medixa.team.index')->with('status', "You've left {$organisation->name}.");
    }

    // ------------------------------------------------------------------ helpers

    private function removalProblem(Organisation $organisation, OrganisationMember $member): ?string
    {
        $manageLevel = (int) config('medixa.manage_level', 4);

        if ((int) $member->user_id === (int) $organisation->owner_user_id) {
            return "The organisation's owner can't be removed or leave.";
        }
        if ($member->level >= $manageLevel && $this->otherManagers($organisation, $member) === 0) {
            return "This is the only level-{$manageLevel} member. Give someone else level {$manageLevel} first.";
        }

        return null;
    }

    private function otherManagers(Organisation $organisation, OrganisationMember $member): int
    {
        return $organisation->members()
            ->where('id', '!=', $member->id)
            ->where('level', '>=', (int) config('medixa.manage_level', 4))
            ->count();
    }

    private function managedOrganisation(Request $request): Organisation
    {
        $organisation = Organisation::currentFor($request->user());
        abort_unless($organisation !== null, 404, "You don't belong to an organisation yet.");
        abort_unless($organisation->isManagedBy($request->user()), 403, 'Only the organisation owner and level-'.config('medixa.manage_level', 4).' members can manage the team.');

        return $organisation;
    }

    /** Participants the user owns and manages that are not in an organisation yet. */
    private function movableParticipants(User $user): Builder
    {
        return Participant::query()
            ->where('owner_user_id', $user->id)
            ->whereNull('organisation_id')
            ->whereHas('accessGrants', fn ($q) => $q->where('user_id', $user->id)->where('level', '>=', (int) config('medixa.manage_level', 4)));
    }

    /** @return array<string, array<int, mixed>> */
    private function detailRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'abn' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * Organisations are for providers. Only someone who already manages a participant (Level 4,
     * e.g. after adding their first participant) can create one; a family member or worker who was
     * only invited to someone else's participant cannot, and does not see Team in the menu.
     */
    private function canCreateOrganisation(User $user): bool
    {
        return Participant::query()->managedBy($user)->exists();
    }

    private function notYetAManager(): RedirectResponse
    {
        return redirect()->route('medixa.participants.index')
            ->with('status', 'Teams are for providers. Add a participant first: once you manage a participant you can set up your organisation and invite your staff.');
    }
}
