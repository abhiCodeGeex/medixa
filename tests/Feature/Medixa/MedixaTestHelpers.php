<?php

namespace Tests\Feature\Medixa;

use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;

/** Shared helpers for Medixa feature tests (owners, users, patients). */
trait MedixaTestHelpers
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
    protected function participantFor(?User $owner = null, array $attributes = []): Participant
    {
        $owner ??= $this->owner();

        return Participant::factory()->create(['owner_user_id' => $owner->id] + $attributes);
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
    protected function assign(User $user, Participant $participant): ParticipantAccess
    {
        return ParticipantAccess::query()->firstOrCreate(
            ['participant_id' => $participant->id, 'user_id' => $user->id],
            ['granted_by' => $participant->owner_user_id],
        );
    }

    /** Make $user a user of the patient's owner (role from a former level) and assign the patient. */
    protected function grant(User $user, Participant $participant, int $level): ParticipantAccess
    {
        [$role, $canEdit] = \App\Services\Medixa\AccountConversion::roleForLevel($level);
        $user->forceFill([
            'care_account' => User::CARE_USER, 'owner_id' => $participant->owner_user_id,
            'care_role' => $role, 'can_edit' => $canEdit,
        ])->save();

        return $this->assign($user, $participant);
    }

    /**
     * Former levels mapped to the new model (spec section 6): 4 -> the patient's owner,
     * 3 -> Doctor + Edit Profile, 2 -> Carer, 1 -> Family.
     */
    protected function userWithLevel(Participant $participant, int $level): User
    {
        if ($level >= 4) {
            return $participant->owner;
        }

        [$role, $canEdit] = \App\Services\Medixa\AccountConversion::roleForLevel($level);

        return $this->userOf($participant->owner, $role, $canEdit, [$participant]);
    }
}
