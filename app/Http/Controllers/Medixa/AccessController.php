<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\Roles;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Who can see a participant: list, change role / Edit Profile, revoke. Managers only. */
class AccessController extends Controller
{
    /** Sidebar "Access": every participant the user manages. */
    public function index(Request $request): View
    {
        // Direct Manager grant, or Manager in the participant's organisation.
        $participants = Participant::query()
            ->managedBy($request->user())
            ->with([
                'organisation',
                'accessGrants' => fn ($q) => $q->with('user')->orderBy('created_at'),
                'invitations' => fn ($q) => $q->whereNull('accepted_at')->where('expires_at', '>', now())->latest(),
            ])
            ->orderBy('first_name')->orderBy('last_name')
            ->get();

        $participants->each(fn (Participant $p) => $p->setRelation('accessGrants', self::byRole($p->accessGrants)));

        return view('medixa.access.index', compact('participants'));
    }

    /** One participant's access page with the invite form. */
    public function show(Request $request, Participant $participant): View
    {
        $this->authorizeManage($request, $participant);

        $grants = self::byRole($participant->accessGrants()->with(['user', 'grantedBy'])->orderBy('created_at')->get());
        $invitations = $participant->invitations()->with('inviter')
            ->whereNull('accepted_at')->where('expires_at', '>', now())->latest()->get();

        $roles = Roles::options();
        $perms = app(SectionPermissions::class);
        $participant->load('sections');
        $visibility = [];
        foreach (SectionPermissions::tickableKeys() as $key) {
            $visibility[$key] = [
                'label' => config('medixa.sections.'.$key.'.label', $key),
                'ticks' => $perms->visibilityFor($participant, $key),
            ];
        }
        $audiences = SectionSettingsController::audienceLabels();

        // Everyone who reaches this participant through its organisation (team page manages them).
        $organisation = $participant->organisation;
        $orgMembers = $organisation
            ? self::byRole($organisation->members()->with('user')->orderBy('created_at')->get())
            : collect();

        return view('medixa.access.show', compact('participant', 'grants', 'invitations', 'roles', 'visibility', 'audiences', 'organisation', 'orgMembers'));
    }

    public function update(Request $request, Participant $participant, ParticipantAccess $access): RedirectResponse
    {
        $this->authorizeManage($request, $participant);
        abort_unless((int) $access->participant_id === (int) $participant->id, 404);

        $data = $request->validate([
            'role' => ['required', Rule::in(Roles::ALL)],
            'can_edit' => ['nullable', 'boolean'],
        ]);
        $newRole = $data['role'];
        $canEdit = $newRole === Roles::MANAGER || $request->boolean('can_edit');

        // Nobody changes their own role, the owner always stays Manager, and there is always a Manager.
        if ((int) $access->user_id === (int) $request->user()->id) {
            return back()->withErrors(['role' => "You can't change your own role. Ask another manager."]);
        }
        if ((int) $access->user_id === (int) $participant->owner_user_id && $newRole !== Roles::MANAGER) {
            return back()->withErrors(['role' => "The participant's owner is always a Manager."]);
        }
        if ($access->role === Roles::MANAGER && $newRole !== Roles::MANAGER && $this->managerCount($participant) <= 1) {
            return back()->withErrors(['role' => 'This is the only Manager. Make someone else a Manager first.']);
        }

        $old = Roles::describe($access->role, (bool) $access->can_edit);
        $access->update(['role' => $newRole, 'can_edit' => $canEdit, 'granted_by' => $request->user()->id]);
        app(SectionPermissions::class)->forget();

        app(AccessLogger::class)->log($participant, 'access_changed', null, 'web',
            ($access->user?->email ?? 'user #'.$access->user_id).': '.$old.' -> '.Roles::describe($newRole, $canEdit));

        return back()->with('status', 'Role updated for '.($access->user?->name ?? 'user').'.');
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
        if ($access->role === Roles::MANAGER && $this->managerCount($participant) <= 1) {
            return back()->withErrors(['access' => "This is the only Manager and can't be removed."]);
        }

        $label = $access->user?->email ?? 'user #'.$access->user_id;
        $access->delete();
        app(SectionPermissions::class)->forget();

        app(AccessLogger::class)->log($participant, 'access_revoked', null, 'web', $label.' ('.$access->describe().')');

        return back()->with('status', 'Access removed for '.$label.'.');
    }

    /** Strongest role first, then oldest first. */
    public static function byRole(Collection $rows): Collection
    {
        return $rows->sortBy([
            fn ($a, $b) => Roles::rank($b->role) <=> Roles::rank($a->role),
            fn ($a, $b) => $a->created_at <=> $b->created_at,
        ])->values();
    }

    private function authorizeManage(Request $request, Participant $participant): void
    {
        abort_unless(app(SectionPermissions::class)->canManage($request->user(), $participant), 403, 'Only managers can manage access to this participant.');
    }

    private function managerCount(Participant $participant): int
    {
        return $participant->accessGrants()->where('role', Roles::MANAGER)->count();
    }
}
