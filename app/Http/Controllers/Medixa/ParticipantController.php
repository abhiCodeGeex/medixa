<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use App\Services\Medixa\SectionPresenter;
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
            ->with('sections')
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

        // Alert chips per patient: Red Alerts (red) and High Risk Health Conditions (orange), only
        // when this account may see the section. Sections are eager-loaded; the list holds only
        // patients the user can open (own or assigned), so the role check needs no extra query.
        $perms = app(SectionPermissions::class);
        $alerts = [];
        foreach ($participants as $participant) {
            $alerts[$participant->id] = [];
            foreach (SectionPresenter::ALERT_SECTIONS as $key => $tone) {
                if (! $this->listCanView($user, $participant, $key, $perms)) {
                    continue;
                }
                $alerts[$participant->id][$tone] = self::alertItems($participant, $key);
            }
        }

        return view('medixa.participants.index', [
            'participants' => $participants,
            'q' => $q,
            'isOwner' => $user->isCareOwner(),
            'alerts' => $alerts,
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
        $sections = self::sectionsFor($user, $participant);

        $via = in_array($request->query('via'), ['qr', 'nfc'], true) ? $request->query('via') : 'portal';
        $logger->log($participant, 'view', null, $via);

        return view('medixa.participants.show', [
            'participant' => $participant,
            'canManage' => $isOwner,
            'canEditProfile' => $perms->canEditProfile($user, $participant),
            'sections' => $sections,
            'users' => $participant->users()->orderBy('name')->get(),
            'available' => $isOwner
                ? $user->careUsers()->whereNotIn('id', $participant->accessGrants()->select('user_id'))->orderBy('name')->get()
                : collect(),
            'roles' => (array) config('medixa.roles'),
        ]);
    }

    /**
     * The sections $user may view, with their data and ticks, in template order.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function sectionsFor(User $user, Participant $participant): array
    {
        $perms = app(SectionPermissions::class);
        $participant->loadMissing('sections');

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
                'ticks' => $ticks,
                'visible' => $ticks[SectionPermissions::SHOW],
                'public' => $ticks[SectionPermissions::SHOW] && $ticks[SectionPermissions::PUBLIC],
                'has_data' => SectionController::hasData($data),
                'can_edit' => $perms->canEdit($user, $participant, $key),
                'updated_at' => $row?->updated_at,
            ];
        }

        return $sections;
    }

    /**
     * Short text of each item of a list section (its first filled-in field), e.g. the alert or
     * condition name. Sections must be loaded.
     *
     * @return list<string>
     */
    public static function alertItems(Participant $participant, string $key): array
    {
        $card = SectionPresenter::card($key, (array) ($participant->sections->firstWhere('section_key', $key)?->data ?? []));

        return array_values(array_filter(array_map(
            fn (array $item): string => (string) ($item[0]['value'] ?? ''),
            $card['items'],
        ), fn (string $line): bool => $line !== ''));
    }

    /** canView for the list page without a per-row assignment query (every listed patient is accessible). */
    private function listCanView(User $user, Participant $participant, string $key, SectionPermissions $perms): bool
    {
        if ($perms->isOwner($user, $participant)) {
            return true;
        }
        if (! $user->isCareUser()) {
            return $perms->canView($user, $participant, $key);
        }
        $ticks = $perms->visibilityFor($participant, $key, $participant->sections->firstWhere('section_key', $key));

        return $ticks[SectionPermissions::SHOW] && ($ticks[(string) ($user->care_role ?: 'family')] ?? false);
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
