<?php

namespace Tests\Feature\Medixa\Access;

use App\Mail\Medixa\InvitationMail;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\ParticipantAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class AccessManagementTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_manager_sees_access_page_with_matrix(): void
    {
        $participant = $this->participantFor(null, ['first_name' => 'Ava', 'last_name' => 'Lee']);
        $family = $this->userWithLevel($participant, 1);

        $this->actingAs($participant->owner)
            ->get(route('medixa.participants.access.index', $participant))
            ->assertOk()
            ->assertSee($family->email)
            ->assertSee('Invite someone')
            ->assertSee('Allergies')
            ->assertSee('Family / carer')
            ->assertSee('V C E D') // level 4 default: view, create, edit, delete
            ->assertSee('= Delete', false);
    }

    public function test_non_manager_gets_403(): void
    {
        $participant = $this->participantFor();
        $worker = $this->userWithLevel($participant, 3);

        $this->actingAs($worker)->get(route('medixa.participants.access.index', $participant))->assertForbidden();
        $this->actingAs($worker)->post(route('medixa.participants.invitations.store', $participant), ['email' => 'x@example.com', 'level' => 1])->assertForbidden();
        $this->actingAs($this->careUser())->get(route('medixa.participants.access.index', $participant))->assertForbidden();
    }

    public function test_manager_invites_new_email(): void
    {
        Mail::fake();
        $participant = $this->participantFor();

        $this->actingAs($participant->owner)
            ->post(route('medixa.participants.invitations.store', $participant), ['email' => 'New.Person@Example.com', 'level' => 2])
            ->assertRedirect()->assertSessionHasNoErrors();

        $invitation = Invitation::query()->where('participant_id', $participant->id)->firstOrFail();
        $this->assertSame('new.person@example.com', $invitation->email);
        $this->assertSame(2, $invitation->level);
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $m) => $m->hasTo('new.person@example.com') && ! $m->granted
            && str_contains($m->url, $invitation->token));
        $this->assertTrue(AccessLog::query()->where('participant_id', $participant->id)->where('action', 'invite')->exists());
    }

    public function test_existing_user_gets_access_directly(): void
    {
        Mail::fake();
        $participant = $this->participantFor();
        $existing = $this->careUser(['email' => 'nurse@example.com']);

        $this->actingAs($participant->owner)
            ->post(route('medixa.participants.invitations.store', $participant), ['email' => 'NURSE@example.com', 'level' => 3])
            ->assertSessionHasNoErrors();

        $access = ParticipantAccess::query()->where('participant_id', $participant->id)->where('user_id', $existing->id)->firstOrFail();
        $this->assertSame(3, $access->level);
        $this->assertSame($participant->owner->id, (int) $access->granted_by);
        $this->assertSame(0, Invitation::query()->count());
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $m) => $m->hasTo('nurse@example.com') && $m->granted);
    }

    public function test_cannot_invite_someone_who_already_has_access(): void
    {
        Mail::fake();
        $participant = $this->participantFor();
        $family = $this->userWithLevel($participant, 1);

        $this->actingAs($participant->owner)
            ->post(route('medixa.participants.invitations.store', $participant), ['email' => $family->email, 'level' => 3])
            ->assertSessionHasErrors('email');

        $this->assertSame(1, ParticipantAccess::query()->where('user_id', $family->id)->value('level'));
        Mail::assertNothingSent();
    }

    public function test_change_level_and_revoke(): void
    {
        $participant = $this->participantFor();
        $family = $this->userWithLevel($participant, 1);
        $access = ParticipantAccess::query()->where('user_id', $family->id)->firstOrFail();

        $this->actingAs($participant->owner)
            ->put(route('medixa.participants.access.update', [$participant, $access]), ['level' => 2])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $access->fresh()->level);
        $this->assertTrue(AccessLog::query()->where('action', 'access_changed')->exists());

        $this->actingAs($participant->owner)
            ->delete(route('medixa.participants.access.destroy', [$participant, $access]))
            ->assertSessionHasNoErrors();
        $this->assertNull($access->fresh());
        $this->assertTrue(AccessLog::query()->where('action', 'access_revoked')->exists());
    }

    public function test_cannot_downgrade_last_manager_or_remove_owner(): void
    {
        $participant = $this->participantFor();
        $ownerAccess = ParticipantAccess::query()->where('participant_id', $participant->id)->where('user_id', $participant->owner_user_id)->firstOrFail();

        $this->actingAs($participant->owner)
            ->put(route('medixa.participants.access.update', [$participant, $ownerAccess]), ['level' => 2])
            ->assertSessionHasErrors('level');
        $this->assertSame(4, $ownerAccess->fresh()->level);

        // A second manager exists: the owner still can't be removed.
        $other = $this->userWithLevel($participant, 4);
        $this->actingAs($other)
            ->delete(route('medixa.participants.access.destroy', [$participant, $ownerAccess]))
            ->assertSessionHasErrors('access');
        $this->assertNotNull($ownerAccess->fresh());
    }

    public function test_cannot_remove_last_manager_who_is_not_owner(): void
    {
        $participant = $this->participantFor();
        $manager = $this->userWithLevel($participant, 4);
        // Owner steps down to level 3 while another manager exists.
        ParticipantAccess::query()->where('participant_id', $participant->id)->where('user_id', $participant->owner_user_id)->update(['level' => 3]);
        $access = ParticipantAccess::query()->where('user_id', $manager->id)->firstOrFail();

        $this->actingAs($manager)
            ->delete(route('medixa.participants.access.destroy', [$participant, $access]))
            ->assertSessionHasErrors('access');
        $this->assertNotNull($access->fresh());
    }

    public function test_cancel_invitation(): void
    {
        $participant = $this->participantFor();
        $invitation = Invitation::query()->create(['participant_id' => $participant->id, 'email' => 'a@example.com', 'level' => 1, 'invited_by' => $participant->owner_user_id]);

        $this->actingAs($participant->owner)
            ->delete(route('medixa.participants.invitations.destroy', [$participant, $invitation]))
            ->assertRedirect();
        $this->assertNull($invitation->fresh());
    }

    public function test_access_index_lists_managed_participants_only(): void
    {
        $user = $this->careUser();
        $managed = $this->participantFor($user, ['first_name' => 'Managed', 'last_name' => 'Person']);
        $other = $this->participantFor(null, ['first_name' => 'Viewonly', 'last_name' => 'Person']);
        $this->grant($user, $other, 2);
        Invitation::query()->create(['participant_id' => $managed->id, 'email' => 'pending@example.com', 'level' => 1, 'invited_by' => $user->id]);

        $this->actingAs($user)->get(route('medixa.access.index'))
            ->assertOk()
            ->assertSee('Managed Person')
            ->assertSee('pending@example.com')
            ->assertDontSee('Viewonly Person');

        $this->actingAs($this->careUser())->get(route('medixa.access.index'))
            ->assertOk()->assertSee('No participants to manage yet');
    }
}
