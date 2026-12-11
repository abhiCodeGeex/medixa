<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Patients (internal name: participants). Owners create and edit their patients and choose which
 * of their users can open each one; users see the patients assigned to them.
 */
class ParticipantController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));

        $participants = Participant::query()
            ->accessibleBy($user)
            ->when($user->isCareOwner(), fn ($query) => $query->withCount('users'))
            ->when($q !== '', function ($query) use ($q): void {
                // Every word must match the first or last name ("Jane Sm" finds Jane Smith).
                foreach (preg_split('/\s+/', $q) as $word) {
                    $like = '%'.addcslashes($word, '%_\\').'%';
                    $query->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like));
                }
            })
            ->orderBy('first_name')->orderBy('last_name')
            ->paginate(25)->withQueryString();

        return view('medixa.participants.index', [
            'participants' => $participants,
            'q' => $q,
            'isOwner' => $user->isCareOwner(),
            'roleLabel' => $user->isCareUser() ? $user->careRoleLabel().($user->can_edit ? ' · Edit Profile' : '') : null,
        ]);
    }

    public function create(Request $request): View
    {
        $owner = $this->owner($request);

        return view('medixa.participants.create', [
            'participant' => new Participant(['status' => 'active', 'id_type' => 'qr_nfc']),
            'users' => $this->ownerUsers($owner),
            'assigned' => [],
        ]);
    }

    public function store(Request $request, AccessLogger $logger): RedirectResponse
    {
        $owner = $this->owner($request);
        $data = $this->validated($request);

        $participant = DB::transaction(function () use ($data, $owner, $request): Participant {
            $participant = Participant::query()->create($data + [
                'owner_user_id' => $owner->id,
                'id_active' => true,
            ]);
            $participant->syncUsers((array) $request->input('users', []), $owner->id);

            return $participant;
        });

        $logger->log($participant, 'participant_created', null, 'portal', $participant->full_name);

        return redirect()->route('medixa.participants.show', $participant)->with('status', 'Patient created.');
    }

    public function show(Request $request, Participant $participant, AccessLogger $logger): View
    {
        $perms = app(SectionPermissions::class);
        $user = $request->user();
        abort_unless($perms->hasAccess($user, $participant), 403);

        $participant->load('sections');
        $isOwner = $perms->isOwner($user, $participant);

        $sections = [];
        foreach ($perms->viewableSections($user, $participant) as $key) {
            $row = $participant->sections->firstWhere('section_key', $key);
            $data = (array) ($row?->data ?? []);
            $ticks = $perms->visibilityFor($participant, $key, $row);
            $sections[$key] = [
                'def' => (array) config('medixa.sections.'.$key),
                'data' => $data,
                'items' => array_values(array_filter((array) ($data['items'] ?? []), 'is_array')),
                'is_list' => SectionPermissions::isList($key),
                'visible' => $ticks[SectionPermissions::SHOW],
                'public' => $ticks[SectionPermissions::SHOW] && $ticks[SectionPermissions::PUBLIC],
                'has_data' => SectionController::hasData($data),
                'can_edit' => $perms->canEdit($user, $participant, $key),
                'updated_at' => $row?->updated_at,
            ];
        }

        $via = in_array($request->query('via'), ['qr', 'nfc'], true) ? $request->query('via') : 'portal';
        $logger->log($participant, 'view', null, $via);

        return view('medixa.participants.show', [
            'participant' => $participant,
            'roleLabel' => SectionPermissions::roleLabel($perms->roleFor($user, $participant)),
            'canManage' => $isOwner,
            'canEditProfile' => $perms->canEditProfile($user, $participant),
            'sections' => $sections,
            'users' => $isOwner ? $participant->users()->orderBy('name')->get() : collect(),
            'available' => $isOwner
                ? $user->careUsers()->whereNotIn('id', $participant->accessGrants()->select('user_id'))->orderBy('name')->get()
                : collect(),
            'roles' => (array) config('medixa.roles'),
        ]);
    }

    public function edit(Request $request, Participant $participant): View
    {
        $this->authorizeManage($request, $participant);

        return view('medixa.participants.edit', [
            'participant' => $participant,
            'users' => $this->ownerUsers($request->user()),
            'assigned' => $participant->users()->pluck('users.id')->map(fn ($id) => (int) $id)->all(),
        ]);
    }

    public function update(Request $request, Participant $participant, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeManage($request, $participant);

        DB::transaction(function () use ($request, $participant): void {
            $participant->update($this->validated($request));
            $participant->syncUsers((array) $request->input('users', []), $request->user()->id);
        });
        app(SectionPermissions::class)->forget();
        $logger->log($participant, 'participant_updated', null, 'portal');

        return redirect()->route('medixa.participants.show', $participant)->with('status', 'Details saved.');
    }

    public function destroy(Request $request, Participant $participant, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeManage($request, $participant);

        $logger->log($participant, 'participant_updated', null, 'portal', 'Archived');
        $participant->delete();

        return redirect()->route('medixa.participants.index')->with('status', $participant->full_name.' archived.');
    }

    private function owner(Request $request): User
    {
        abort_unless($request->user()->isCareOwner(), 403, 'Only owners add patients.');

        return $request->user();
    }

    private function authorizeManage(Request $request, Participant $participant): void
    {
        abort_unless(app(SectionPermissions::class)->canManage($request->user(), $participant), 403);
    }

    /** @return Collection<int, User> */
    private function ownerUsers(User $owner): Collection
    {
        return $owner->careUsers()->orderBy('name')->get();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in(array_keys((array) config('medixa.statuses')))],
            'id_type' => ['required', Rule::in(array_keys((array) config('medixa.id_types')))],
            'users' => ['nullable', 'array'],
            'users.*' => ['integer'],
        ]);
        unset($data['users']);

        return $data;
    }
}
