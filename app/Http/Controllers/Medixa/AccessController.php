<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Who can see a participant: list, change level, revoke. Managers (level >= manage_level) only. */
class AccessController extends Controller
{
    /** Sidebar "Access": every participant the user manages. */
    public function index(Request $request): View
    {
        $manageLevel = (int) config('medixa.manage_level', 4);

        $userId = $request->user()->id;

        // Direct level-4 grant, or level 4 in the participant's organisation.
        $participants = Participant::query()
            ->where(fn ($q) => $q
                ->whereHas('accessGrants', fn ($g) => $g->where('user_id', $userId)->where('level', '>=', $manageLevel))
                ->orWhereIn('organisation_id', OrganisationMember::query()->select('organisation_id')
                    ->where('user_id', $userId)->where('level', '>=', $manageLevel)))
            ->with([
                'organisation',
                'accessGrants' => fn ($q) => $q->with('user')->orderByDesc('level')->orderBy('created_at'),
                'invitations' => fn ($q) => $q->whereNull('accepted_at')->where('expires_at', '>', now())->latest(),
            ])
            ->orderBy('first_name')->orderBy('last_name')
            ->get();

        return view('medixa.access.index', compact('participants'));
    }

    /** One participant's access page with the invite form. */
    public function show(Request $request, Participant $participant): View
    {
        $this->authorizeManage($request, $participant);

        $grants = $participant->accessGrants()->with(['user', 'grantedBy'])->orderByDesc('level')->orderBy('created_at')->get();
        $invitations = $participant->invitations()->with('inviter')
            ->whereNull('accepted_at')->where('expires_at', '>', now())->latest()->get();

        $levels = (array) config('medixa.levels', []);
        $matrix = [];
        foreach ((array) config('medixa.sections', []) as $key => $section) {
            $matrix[$key] = ['label' => $section['label'] ?? $key, 'levels' => SectionPermissions::defaultsFor($key)];
        }

        // Everyone who reaches this participant through its organisation (team page manages them).
        $organisation = $participant->organisation;
        $orgMembers = $organisation
            ? $organisation->members()->with('user')->orderByDesc('level')->orderBy('created_at')->get()
            : collect();

        $actionLabels = [
            SectionPermissions::VIEW => ['V', 'View'],
            SectionPermissions::CREATE => ['C', 'Create'],
            SectionPermissions::EDIT => ['E', 'Edit'],
            SectionPermissions::DELETE => ['D', 'Delete'],
        ];

        return view('medixa.access.show', compact('participant', 'grants', 'invitations', 'levels', 'matrix', 'organisation', 'orgMembers', 'actionLabels'));
    }

    public function update(Request $request, Participant $participant, ParticipantAccess $access): RedirectResponse
    {
        $this->authorizeManage($request, $participant);
        abort_unless((int) $access->participant_id === (int) $participant->id, 404);

        $data = $request->validate([
            'level' => ['required', 'integer', Rule::in(array_keys((array) config('medixa.levels', [])))],
        ]);
        $newLevel = (int) $data['level'];
        $manageLevel = (int) config('medixa.manage_level', 4);

        // Nobody sets their own level, and the participant's owner always keeps manager level.
        if ((int) $access->user_id === (int) $request->user()->id) {
            return back()->withErrors(['level' => "You can't change your own level. Ask another level-{$manageLevel} manager."]);
        }
        if ((int) $access->user_id === (int) $participant->owner_user_id && $newLevel < $manageLevel) {
            return back()->withErrors(['level' => "The participant's owner always keeps level {$manageLevel}."]);
        }
        if ($access->level >= $manageLevel && $newLevel < $manageLevel && $this->managerCount($participant) <= 1) {
            return back()->withErrors(['level' => 'This is the only person who can manage access. Give someone else level '.$manageLevel.' first.']);
        }

        $old = $access->level;
        $access->update(['level' => $newLevel, 'granted_by' => $request->user()->id]);
        app(SectionPermissions::class)->forget();

        app(AccessLogger::class)->log($participant, 'access_changed', null, 'web',
            ($access->user?->email ?? 'user #'.$access->user_id).": level {$old} -> {$newLevel}");

        return back()->with('status', 'Access level updated for '.($access->user?->name ?? 'user').'.');
    }

    public function destroy(Request $request, Participant $participant, ParticipantAccess $access): RedirectResponse
    {
        $this->authorizeManage($request, $participant);
        abort_unless((int) $access->participant_id === (int) $participant->id, 404);

        if ((int) $access->user_id === (int) $request->user()->id) {
            return back()->withErrors(['access' => "You can't remove your own access. Ask another manager."]);
        }
        if ((int) $access->user_id === (int) $participant->owner_user_id) {
            return back()->withErrors(['access' => "The participant's owner can't be removed."]);
        }
        if ($access->level >= (int) config('medixa.manage_level', 4) && $this->managerCount($participant) <= 1) {
            return back()->withErrors(['access' => "This is the only person who can manage access and can't be removed."]);
        }

        $label = $access->user?->email ?? 'user #'.$access->user_id;
        $access->delete();
        app(SectionPermissions::class)->forget();

        app(AccessLogger::class)->log($participant, 'access_revoked', null, 'web', $label.' (level '.$access->level.')');

        return back()->with('status', 'Access removed for '.$label.'.');
    }

    private function authorizeManage(Request $request, Participant $participant): void
    {
        abort_unless(app(SectionPermissions::class)->canManage($request->user(), $participant), 403, 'Only providers / coordinators can manage access to this participant.');
    }

    private function managerCount(Participant $participant): int
    {
        return $participant->accessGrants()->where('level', '>=', (int) config('medixa.manage_level', 4))->count();
    }
}
