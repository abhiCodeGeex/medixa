<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\Participant;
use App\Models\User;
use App\Services\Medixa\CareAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * The owner's Users page: their Family / Carer / Doctor users, "Edit Profile" and the patients
 * each user can open (docs/owners-patients-spec.md, section 2). Owners only.
 */
class UserController extends Controller
{
    public function __construct(private readonly CareAccounts $accounts) {}

    public function index(Request $request): View
    {
        $owner = $this->owner($request);

        $users = $owner->careUsers()
            ->with(['assignedPatients' => fn ($q) => $q->orderBy('first_name')->orderBy('last_name')])
            ->orderBy('name')
            ->get();

        $invitations = Invitation::query()
            ->whereIn('user_id', $users->modelKeys())
            ->whereNull('accepted_at')
            ->get()->keyBy('user_id');

        return view('medixa.users.index', [
            'users' => $users,
            'invitations' => $invitations,
            'roles' => (array) config('medixa.roles'),
        ]);
    }

    public function create(Request $request): View
    {
        $owner = $this->owner($request);

        return view('medixa.users.create', [
            'user' => new User(['care_role' => 'carer']),
            'patients' => $this->patients($owner),
            'assigned' => array_map('intval', (array) $request->query('patients', [])),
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
            [, $message] = $this->accounts->createUser($owner, $data + ['can_edit' => $request->boolean('can_edit')]);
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
            'patients' => $this->patients($owner),
            'assigned' => $account->assignedPatients()->pluck('medixa_participants.id')->map(fn ($id) => (int) $id)->all(),
            'roles' => (array) config('medixa.roles'),
            'pending' => $account->hasPendingCareInvitation(),
        ]);
    }

    public function update(Request $request, int $user): RedirectResponse
    {
        $owner = $this->owner($request);
        $account = $this->find($owner, $user);
        $data = $request->validate($this->rules() + ['name' => ['nullable', 'string', 'max:255']]);

        // The form always lists every patient: nothing ticked = no patients.
        $this->accounts->updateUser($owner, $account, ['can_edit' => $request->boolean('can_edit'), 'patients' => (array) ($data['patients'] ?? [])] + $data);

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

    /** @return Collection<int, Participant> */
    private function patients(User $owner): Collection
    {
        return Participant::query()->where('owner_user_id', $owner->id)
            ->orderBy('first_name')->orderBy('last_name')->get();
    }

    /** @return array<string, array<int, mixed>> */
    private function rules(): array
    {
        return [
            'role' => ['required', Rule::in(array_keys((array) config('medixa.roles')))],
            'can_edit' => ['nullable', 'boolean'],
            'patients' => ['nullable', 'array'],
            'patients.*' => ['integer'],
        ];
    }
}
