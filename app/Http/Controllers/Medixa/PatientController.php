<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use App\Services\Medixa\SectionEntries;
use App\Services\Medixa\SectionPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Patients (internal name: patients). Owners create and edit their patients and choose which
 * of their users can open each one; users see the patients assigned to them.
 */
class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));

        $patients = Patient::query()
            ->accessibleBy($user)
            ->with('sections')
            ->when($user->isCareOwner(), fn ($query) => $query->withCount('users'))
            ->when($q !== '', function ($query) use ($q): void {
                // A Patient ID ("MX-00012", "mx12") or number finds that patient.
                if (preg_match('/^(?:mx-?)?0*(\d+)$/i', $q, $m)) {
                    $query->whereKey((int) $m[1]);

                    return;
                }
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
        foreach ($patients as $patient) {
            $alerts[$patient->id] = [];
            foreach (SectionPresenter::ALERT_SECTIONS as $key => $tone) {
                if (! $this->listCanView($user, $patient, $key, $perms)) {
                    continue;
                }
                $alerts[$patient->id][$tone] = self::alertItems($patient, $key);
            }
        }

        return view('medixa.patients.index', [
            'patients' => $patients,
            'q' => $q,
            'isOwner' => $user->isCareOwner(),
            'alerts' => $alerts,
        ]);
    }

    public function create(Request $request): View
    {
        $owner = $this->owner($request);

        return view('medixa.patients.create', [
            'patient' => new Patient(['status' => 'active', 'id_type' => 'qr_nfc']),
            'users' => $this->ownerUsers($owner),
            'assigned' => [],
        ]);
    }

    public function store(Request $request, AccessLogger $logger): RedirectResponse
    {
        $owner = $this->owner($request);
        $data = $this->validated($request);

        $patient = DB::transaction(function () use ($data, $owner, $request): Patient {
            $patient = Patient::query()->create($data + [
                'owner_user_id' => $owner->id,
                'id_active' => true,
            ]);
            $patient->syncUsers((array) $request->input('users', []), $owner->id);

            return $patient;
        });

        $logger->log($patient, 'patient_created', null, 'portal', $patient->full_name);

        return redirect()->route('medixa.patients.show', $patient)->with('status', 'Patient created.');
    }

    public function show(Request $request, Patient $patient, AccessLogger $logger): View
    {
        $perms = app(SectionPermissions::class);
        $user = $request->user();
        abort_unless($perms->hasAccess($user, $patient), 403);

        $isOwner = $perms->isOwner($user, $patient);
        // The owner gets the full profile (client design); users get the patient page.
        if ($isOwner) {
            return app(PatientProfileController::class)->show($request, $patient, $logger);
        }

        $patient->load('sections');
        $sections = self::sectionsFor($user, $patient);

        $via = in_array($request->query('via'), ['qr', 'nfc'], true) ? $request->query('via') : 'portal';
        $logger->log($patient, 'view', null, $via);

        return view('medixa.patients.show', [
            'patient' => $patient,
            'canManage' => $isOwner,
            'canEditProfile' => $perms->canEditProfile($user, $patient),
            'sections' => $sections,
            'users' => $patient->users()->orderBy('name')->get(),
            'available' => $isOwner
                ? $user->careUsers()->whereNotIn('id', $patient->accessGrants()->select('user_id'))->orderBy('name')->get()
                : collect(),
            'roles' => (array) config('medixa.roles'),
        ]);
    }

    /**
     * The sections $user may view, with their data and ticks, in template order.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function sectionsFor(User $user, Patient $patient): array
    {
        $perms = app(SectionPermissions::class);
        $patient->loadMissing('sections');

        $sections = [];
        foreach ($perms->viewableSections($user, $patient) as $key) {
            $row = $patient->sections->firstWhere('section_key', $key);
            if ($row !== null) {
                SectionEntries::ensure($row); // entries get their id / added time once
            }
            $data = (array) ($row?->data ?? []);
            $ticks = $perms->visibilityFor($patient, $key, $row);
            $entries = SectionEntries::sorted($key, $data);
            $sections[$key] = [
                'def' => (array) config('medixa.sections.'.$key),
                'data' => $data,
                // Entries newest first: values only ('items') and with id / dates ('entries').
                'items' => array_column($entries, 'values'),
                'entries' => $entries,
                'is_list' => SectionPermissions::isList($key),
                'ticks' => $ticks,
                'visible' => $ticks[SectionPermissions::SHOW],
                'public' => $ticks[SectionPermissions::SHOW] && $ticks[SectionPermissions::PUBLIC],
                'has_data' => SectionController::hasData($data),
                'can_edit' => $perms->canEdit($user, $patient, $key),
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
    public static function alertItems(Patient $patient, string $key): array
    {
        $card = SectionPresenter::card($key, (array) ($patient->sections->firstWhere('section_key', $key)?->data ?? []));

        return array_values(array_filter(array_map(
            fn (array $item): string => (string) ($item[0]['value'] ?? ''),
            $card['items'],
        ), fn (string $line): bool => $line !== ''));
    }

    /** canView for the list page without a per-row assignment query (every listed patient is accessible). */
    private function listCanView(User $user, Patient $patient, string $key, SectionPermissions $perms): bool
    {
        if ($perms->isOwner($user, $patient)) {
            return true;
        }
        if (! $user->isCareUser()) {
            return $perms->canView($user, $patient, $key);
        }
        $ticks = $perms->visibilityFor($patient, $key, $patient->sections->firstWhere('section_key', $key));

        return $ticks[SectionPermissions::SHOW] && ($ticks[(string) ($user->care_role ?: 'family')] ?? false);
    }

    public function edit(Request $request, Patient $patient): View
    {
        $this->authorizeManage($request, $patient);

        return view('medixa.patients.edit', [
            'patient' => $patient,
            'users' => $this->ownerUsers($request->user()),
            'assigned' => $patient->users()->pluck('users.id')->map(fn ($id) => (int) $id)->all(),
        ]);
    }

    public function update(Request $request, Patient $patient, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeManage($request, $patient);

        DB::transaction(function () use ($request, $patient): void {
            $patient->update($this->validated($request));
            $patient->syncUsers((array) $request->input('users', []), $request->user()->id);
        });
        app(SectionPermissions::class)->forget();
        $logger->log($patient, 'patient_updated', null, 'portal');

        return redirect()->route('medixa.patients.show', $patient)->with('status', 'Details saved.');
    }

    public function destroy(Request $request, Patient $patient, AccessLogger $logger): RedirectResponse
    {
        $this->authorizeManage($request, $patient);

        $logger->log($patient, 'patient_updated', null, 'portal', 'Archived');
        $patient->delete();

        return redirect()->route('medixa.patients.index')->with('status', $patient->full_name.' archived.');
    }

    private function owner(Request $request): User
    {
        abort_unless($request->user()->isCareOwner(), 403, 'Only owners add patients.');

        return $request->user();
    }

    private function authorizeManage(Request $request, Patient $patient): void
    {
        abort_unless(app(SectionPermissions::class)->canManage($request->user(), $patient), 403);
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
            'photo_expires_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys((array) config('medixa.statuses')))],
            'id_type' => ['required', Rule::in(array_keys((array) config('medixa.id_types')))],
            'users' => ['nullable', 'array'],
            'users.*' => ['integer'],
        ]);
        unset($data['users']);

        return $data;
    }
}
