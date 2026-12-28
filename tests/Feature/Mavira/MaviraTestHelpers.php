<?php

namespace Tests\Feature\Mavira;

use App\Models\Mavira\Patient;
use App\Models\Mavira\PatientAccess;
use App\Models\User;

/** Shared helpers for Mavira Health feature tests (owners, users, patients). */
trait MaviraTestHelpers
{
    /** An owner account. */
    protected function careUser(array $attributes = []): User
    {
        return User::factory()->owner()->create($attributes);
    }

    protected function owner(array $attributes = []): User
    {
        return User::factory()->owner()->create($attributes);
    }

    /** A patient owned by a new (or given) owner. */
    protected function patientFor(?User $owner = null, array $attributes = []): Patient
    {
        $owner ??= $this->owner();

        return Patient::factory()->create(['owner_user_id' => $owner->id] + $attributes);
    }

    /** A user of $owner with a role and Edit Profile, assigned to the given patients. */
    protected function userOf(User $owner, string $role = 'carer', bool $canEdit = false, array $patients = [], array $attributes = []): User
    {
        $user = User::factory()->careUser($owner, $role, $canEdit)->create($attributes);
        foreach ($patients as $patient) {
            $this->assign($user, $patient);
        }

        return $user;
    }

    /** Assign a patient to a user (role and Edit Profile are on the user). */
    protected function assign(User $user, Patient $patient): PatientAccess
    {
        return PatientAccess::query()->firstOrCreate(
            ['patient_id' => $patient->id, 'user_id' => $user->id],
            ['granted_by' => $patient->owner_user_id],
        );
    }

    /** Make $user a user of the patient's owner (role from a former level) and assign the patient. */
    protected function grant(User $user, Patient $patient, int $level): PatientAccess
    {
        [$role, $canEdit] = \App\Services\Mavira\AccountConversion::roleForLevel($level);
        $user->forceFill([
            'care_account' => User::CARE_USER, 'owner_id' => $patient->owner_user_id,
            'care_role' => $role, 'can_edit' => $canEdit,
        ])->save();

        return $this->assign($user, $patient);
    }

    /**
     * Former levels mapped to the new model (spec section 6): 4 -> the patient's owner,
     * 3 -> Doctor + Edit Profile, 2 -> Carer, 1 -> Family.
     */
    protected function userWithLevel(Patient $patient, int $level): User
    {
        if ($level >= 4) {
            return $patient->owner;
        }

        [$role, $canEdit] = \App\Services\Mavira\AccountConversion::roleForLevel($level);

        return $this->userOf($patient->owner, $role, $canEdit, [$patient]);
    }
}
