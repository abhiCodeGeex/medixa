<?php

namespace Tests\Feature\Medixa\Access;

use App\Models\Medixa\Organisation;
use App\Models\Medixa\ParticipantAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** Nobody can change their own level or remove themselves; the owner always keeps level 4. */
class SelfLevelChangeTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_a_manager_cannot_change_or_remove_their_own_participant_access(): void
    {
        $participant = $this->participantFor();
        $other = $this->userWithLevel($participant, 4);
        $mine = ParticipantAccess::query()->where('participant_id', $participant->id)->where('user_id', $other->id)->firstOrFail();

        $this->actingAs($other)->put(route('medixa.participants.access.update', [$participant, $mine]), ['level' => 1])
            ->assertSessionHasErrors('level');
        $this->actingAs($other)->delete(route('medixa.participants.access.destroy', [$participant, $mine]))
            ->assertSessionHasErrors('access');
        $this->assertSame(4, $mine->fresh()->level);

        // The page shows no level picker on their own row.
        $this->actingAs($other)->get(route('medixa.participants.access.index', $participant))
            ->assertOk()->assertSee('Another manager can change your level.');
    }

    public function test_the_owner_always_keeps_level_4(): void
    {
        $participant = $this->participantFor();
        $other = $this->userWithLevel($participant, 4);
        $ownerAccess = ParticipantAccess::query()->where('participant_id', $participant->id)->where('user_id', $participant->owner_user_id)->firstOrFail();

        $this->actingAs($other)->put(route('medixa.participants.access.update', [$participant, $ownerAccess]), ['level' => 2])
            ->assertSessionHasErrors('level');
        $this->assertSame(4, $ownerAccess->fresh()->level);
    }

    public function test_another_manager_can_still_change_someone_else(): void
    {
        $participant = $this->participantFor();
        $worker = $this->userWithLevel($participant, 2);
        $access = ParticipantAccess::query()->where('participant_id', $participant->id)->where('user_id', $worker->id)->firstOrFail();

        $this->actingAs($participant->owner)->put(route('medixa.participants.access.update', [$participant, $access]), ['level' => 3])
            ->assertSessionHasNoErrors();
        $this->assertSame(3, $access->fresh()->level);
    }

    public function test_team_managers_cannot_change_or_remove_themselves(): void
    {
        $owner = $this->careUser();
        $organisation = Organisation::createFor($owner, 'Test Care');
        $manager = $this->careUser();
        $member = $organisation->members()->create(['user_id' => $manager->id, 'level' => 4]);

        // Acting in the owner's organisation as a level-4 member.
        $this->actingAs($manager)->put(route('medixa.team.members.update', $member), ['level' => 1])->assertSessionHasErrors('level');
        $this->actingAs($manager)->delete(route('medixa.team.members.destroy', $member))->assertSessionHasErrors('member');
        $this->assertSame(4, $member->fresh()->level);
    }
}
