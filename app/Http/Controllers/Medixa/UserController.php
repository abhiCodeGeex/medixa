<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\Patient;
use App\Models\User;
use App\Services\Medixa\CareAccounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * The owner's Users page: their Family / Carer / Doctor users, "Edit Profile" and the patients
 * each user can open (docs/owners-patients-spec.md, section 2). Owners only.
 */
class UserController extends Controller
{
    /** Patient names shown per row on the Users page; the rest are counted. */
    private const ROW_PATIENTS = 3;

    private const OPTIONS_PER_PAGE = 25;

    /** "Select all" in the patient picker takes at most this many patients. */
    private const MAX_SELECT_ALL = 5000;

    public function __construct(private readonly CareAccounts $accounts) {}

    public function index(Request $request): View
    {
        $owner = $this->owner($request);
        $roles = (array) config('medixa.roles');

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'role' => in_array($request->query('role'), array_keys($roles), true) ? (string) $request->query('role') : '',
            'edit' => in_array($request->query('edit'), ['yes', 'no'], true) ? (string) $request->query('edit') : '',
            'status' => in_array($request->query('status'), ['active', 'pending'], true) ? (string) $request->query('status') : '',
            'patient' => trim((string) $request->query('patient', '')),
        ];

        $pendingInvite = fn ($q) => $q->select(DB::raw(1))->from('medixa_invitations')
            ->whereColumn('medixa_invitations.user_id', 'users.id')->whereNull('medixa_invitations.accepted_at');

        $users = $owner->careUsers()
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                foreach (preg_split('/\s+/', $filters['q']) as $word) {
                    $like = '%'.addcslashes($word, '%_\\').'%';
                    $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
                }
            })
            ->when($filters['role'] !== '', fn ($query) => $query->where('care_role', $filters['role']))
            ->when($filters['edit'] !== '', fn ($query) => $query->where('can_edit', $filters['edit'] === 'yes'))
            ->when($filters['status'] === 'pending', fn ($query) => $query->whereExists($pendingInvite))
            ->when($filters['status'] === 'active', fn ($query) => $query->whereNotExists($pendingInvite))
            ->when($filters['patient'] !== '', fn ($query) => $query->whereHas('assignedPatients', fn ($p) => self::nameSearch($p, $filters['patient'])))
            // Only the first few patient names per row; the count says how many more.
            ->with(['assignedPatients' => fn ($q) => $q->orderBy('first_name')->orderBy('last_name')->limit(self::ROW_PATIENTS)])
            ->withCount('assignedPatients')
            ->orderBy('name')
            ->paginate(25)->withQueryString();

        $invitations = Invitation::query()
            ->whereIn('user_id', $users->getCollection()->modelKeys())
            ->whereNull('accepted_at')
            ->get()->keyBy('user_id');

        return view('medixa.users.index', [
            'users' => $users,
            'invitations' => $invitations,
            'roles' => $roles,
            'filters' => $filters,
            'filtered' => array_filter($filters) !== [],
            'total' => $owner->careUsers()->count(),
            'rowPatients' => self::ROW_PATIENTS,
        ]);
    }

    /**
     * Patient picker on the user form (JSON): the owner's patients matching ?q=, a page at a time.
     * ?all=1 returns every match (up to MAX_SELECT_ALL), for "Select all".
     */
    public function patientOptions(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $q = trim((string) $request->query('q', ''));

        $query = Patient::query()->where('owner_user_id', $owner->id)
            ->when($q !== '', fn ($p) => self::nameSearch($p, $q))
            ->orderBy('first_name')->orderBy('last_name');

        if ($request->boolean('all')) {
            $rows = $query->limit(self::MAX_SELECT_ALL)->get(['id', 'first_name', 'last_name', 'date_of_birth']);

            return response()->json(['data' => $rows->map(fn (Patient $p) => self::option($p))->values()]);
        }

        $page = $query->paginate(self::OPTIONS_PER_PAGE, ['id', 'first_name', 'last_name', 'date_of_birth']);

        return response()->json([
            'data' => collect($page->items())->map(fn (Patient $p) => self::option($p))->values(),
            'total' => $page->total(),
            'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
        ]);
    }

    public function create(Request $request): View
    {
        $owner = $this->owner($request);

        return view('medixa.users.create', [
            'user' => new User(['care_role' => 'carer']),
            'selected' => $this->selected($owner, $request, array_map('intval', (array) $request->query('patients', []))),
            'patientTotal' => $this->patientCount($owner),
            'roles' => (array) config('medixa.roles'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $owner = $this->owner($request);
        $data = $request->validate($this->rules() + [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        try {
            [, $message] = $this->accounts->createUser($owner, ['patients' => $this->submittedPatients($request, $data), 'can_edit' => $request->boolean('can_edit')] + $data);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['email' => $e->getMessage()]);
        }

        return redirect()->route('medixa.users.index')->with('status', $message);
    }

    public function edit(Request $request, int $user): View
    {
        $owner = $this->owner($request);
        $account = $this->find($owner, $user);

        return view('medixa.users.edit', [
            'user' => $account,
            'selected' => $this->selected($owner, $request, $account->assignedPatients()->pluck('medixa_patients.id')->map(fn ($id) => (int) $id)->all()),
            'patientTotal' => $this->patientCount($owner),
            'roles' => (array) config('medixa.roles'),
            'pending' => $account->hasPendingCareInvitation(),
        ]);
    }

    public function update(Request $request, int $user): RedirectResponse
    {
        $owner = $this->owner($request);
        $account = $this->find($owner, $user);
        $data = $request->validate($this->rules() + ['name' => ['nullable', 'string', 'max:255']]);

        // The form always sends the whole selection: nothing selected = no patients.
        $this->accounts->updateUser($owner, $account, ['can_edit' => $request->boolean('can_edit'), 'patients' => $this->submittedPatients($request, $data)] + $data);

        return redirect()->route('medixa.users.index')->with('status', $account->name.' updated.');
    }

    /** Remove the user (or cancel a pending invitation). */
    public function destroy(Request $request, int $user): RedirectResponse
    {
        $owner = $this->owner($request);
        $account = $this->find($owner, $user);
        $pending = $account->hasPendingCareInvitation();

        $this->accounts->removeUser($owner, $account);

        return redirect()->route('medixa.users.index')
            ->with('status', $pending ? "Invitation to {$account->email} cancelled." : "{$account->name} was removed and no longer has access.");
    }

    public function resend(Request $request, int $user): RedirectResponse
    {
        $owner = $this->owner($request);
        $account = $this->find($owner, $user);

        $this->accounts->resend($account, $owner);

        return back()->with('status', "Invitation sent again to {$account->email}.");
    }

    // ------------------------------------------------------------------ helpers

    private function owner(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->isCareOwner(), 403, 'Only owners manage users.');

        return $user;
    }

    private function find(User $owner, int $id): User
    {
        return User::query()
            ->where('care_account', User::CARE_USER)
            ->where('owner_id', $owner->id)
            ->findOrFail($id);
    }

    /**
     * The selected patients for the form, as options: after a failed submit the submitted ones,
     * otherwise $ids. Only the owner's patients.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, array{id: int, name: string, dob: ?string}>
     */
    private function selected(User $owner, Request $request, array $ids): Collection
    {
        if ($request->old('patient_ids') !== null) {
            $ids = self::parseIds((string) $request->old('patient_ids'));
        } elseif ($request->old('patients') !== null) {
            $ids = array_map('intval', (array) $request->old('patients'));
        }

        if ($ids === []) {
            return collect();
        }

        return Patient::query()->where('owner_user_id', $owner->id)->whereIn('id', $ids)
            ->orderBy('first_name')->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'date_of_birth'])
            ->map(fn (Patient $p) => self::option($p))->values();
    }

    private function patientCount(User $owner): int
    {
        return Patient::query()->where('owner_user_id', $owner->id)->count();
    }

    /**
     * The form sends the selection as one comma-separated field (patient_ids), so thousands of
     * patients don't run into PHP's max_input_vars; patients[] is still accepted.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    private function submittedPatients(Request $request, array $data): array
    {
        if ($request->has('patient_ids')) {
            return self::parseIds((string) $request->input('patient_ids'));
        }

        return array_map('intval', (array) ($data['patients'] ?? []));
    }

    /** @return array<int, int> */
    private static function parseIds(string $ids): array
    {
        return array_values(array_unique(array_filter(array_map('intval', explode(',', $ids)))));
    }

    /**
     * Every word must match the first or last name ("Jane Sm" finds Jane Smith).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<Patient>|\Illuminate\Database\Eloquent\Relations\Relation<Patient, *, *>  $query
     */
    private static function nameSearch($query, string $q): mixed
    {
        foreach (preg_split('/\s+/', $q) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like));
        }

        return $query;
    }

    /** @return array{id: int, name: string, dob: ?string} */
    private static function option(Patient $p): array
    {
        return ['id' => (int) $p->id, 'name' => $p->full_name, 'dob' => $p->date_of_birth?->format('j M Y')];
    }

    /** @return array<string, array<int, mixed>> */
    private function rules(): array
    {
        return [
            'role' => ['required', Rule::in(array_keys((array) config('medixa.roles')))],
            'can_edit' => ['nullable', 'boolean'],
            'patients' => ['nullable', 'array'],
            'patients.*' => ['integer'],
            'patient_ids' => ['nullable', 'string', 'regex:/^[0-9,]*$/'],
        ];
    }
}
