<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Patient;
use App\Models\User;
use App\Services\Medixa\CareAccounts;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * "Access & Permissions (Authorised Users)" panel on the patient page (owner only, spec 6c): the
 * assigned users with their role and Edit Profile (on the user: a change applies to all of that
 * user's patients); add one of the owner's users or invite a new one; remove the patient from a
 * user (the user stays).
 */
class PatientAccessController extends Controller
{
    public function __construct(private readonly CareAccounts $accounts) {}

    /** Add an existing user (user_id) or invite a new one (name + email), with role and Edit Profile. */
    public function store(Request $request, Patient $patient): RedirectResponse
    {
        $owner = $this->owner($request, $patient);

        $data = $request->validate([
            'user_id' => ['nullable', 'integer', 'required_without:email'],
            'name' => ['nullable', 'string', 'max:255', 'required_with:email'],
            'email' => ['nullable', 'email', 'max:255', 'required_without:user_id'],
            'role' => ['required', Rule::in(array_keys((array) config('medixa.roles')))],
            'can_edit' => ['nullable', 'boolean'],
        ]);
        $canEdit = $request->boolean('can_edit');

        if (! empty($data['user_id'])) {
            $user = $this->user($owner, (int) $data['user_id']);
            $this->accounts->assign($owner, $user, $patient, $data['role'], $canEdit);

            return $this->back($patient, "{$user->name} can now open {$patient->full_name}.");
        }

        try {
            [$user, $message] = $this->accounts->createUser($owner, [
                'name' => (string) $data['name'],
                'email' => (string) $data['email'],
                'role' => $data['role'],
                'can_edit' => $canEdit,
                'patients' => [$patient->id],
            ]);
        } catch (InvalidArgumentException $e) {
            return redirect()->to(route('medixa.patients.show', $patient).'#access')
                ->withInput()->withErrors(['email' => $e->getMessage()]);
        }

        return $this->back($patient, $message);
    }

    public function update(Request $request, Patient $patient, int $user): RedirectResponse
    {
        $owner = $this->owner($request, $patient);
        $account = $this->user($owner, $user);
        abort_unless($patient->accessGrants()->where('user_id', $account->id)->exists(), 404);

        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys((array) config('medixa.roles')))],
            'can_edit' => ['nullable', 'boolean'],
        ]);

        $this->accounts->setRole($owner, $account, $data['role'], $request->boolean('can_edit'));

        return $this->back($patient, "{$account->name} updated (applies to all of their patients).");
    }

    public function destroy(Request $request, Patient $patient, int $user): RedirectResponse
    {
        $owner = $this->owner($request, $patient);
        $account = $this->user($owner, $user);

        $this->accounts->unassign($owner, $account, $patient);

        return $this->back($patient, "{$account->name} no longer has access to {$patient->full_name}.");
    }

    private function owner(Request $request, Patient $patient): User
    {
        abort_unless(app(SectionPermissions::class)->canManage($request->user(), $patient), 403);

        return $request->user();
    }

    private function user(User $owner, int $id): User
    {
        return User::query()->where('care_account', User::CARE_USER)->where('owner_id', $owner->id)->findOrFail($id);
    }

    private function back(Patient $patient, string $message): RedirectResponse
    {
        return redirect()->to(route('medixa.patients.show', $patient).'#access')->with('status', $message);
    }
}
