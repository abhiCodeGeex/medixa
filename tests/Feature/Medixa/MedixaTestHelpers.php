<?php

namespace Tests\Feature\Medixa;

use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;

/** Shared helpers for Medixa feature tests. */
trait MedixaTestHelpers
{
    protected function careUser(array $attributes = []): User
    {
        return User::factory()->portal()->create($attributes);
    }

    /** A participant owned by a new (or given) user, who holds level 4. */
    protected function participantFor(?User $owner = null, array $attributes = []): Participant
    {
        $owner ??= $this->careUser();

        return Participant::factory()->create(['owner_user_id' => $owner->id] + $attributes);
    }

    protected function grant(User $user, Participant $participant, int $level): ParticipantAccess
    {
        return ParticipantAccess::query()->updateOrCreate(
            ['participant_id' => $participant->id, 'user_id' => $user->id],
            ['level' => $level],
        );
    }

    /** A user holding $level on $participant. */
    protected function userWithLevel(Participant $participant, int $level): User
    {
        $user = $this->careUser();
        $this->grant($user, $participant, $level);

        return $user;
    }
}
