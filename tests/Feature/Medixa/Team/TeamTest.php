<?php

namespace Tests\Feature\Medixa\Team;

use App\Mail\Medixa\InvitationMail;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\Organisation;
use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\Participant;
use App\Models\User;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private function orgWithOwner(?User $owner = null): Organisation
    {
        return Organisation::createFor($owner ?? $this->careUser(), 'Sunrise Care');
    }

    private function member(Organisation $organisation, int $level, array $attributes = []): User
    {
        $user = $this->careUser($attributes);
        $organisation->members()->create(['user_id' => $user->id, 'level' => $level]);

        return $user;
    }

    public function test_user_without_organisation_sees_create_form(): void
    {
        // A manager: owns (level 4 on) at least one participant.
        $owner = $this->careUser();
        $this->participantFor($owner);

        $this->actingAs($owner)->get(route('medixa.team.index'))
            ->assertOk()->assertSee('Create your organisation');
    }

    public function test_someone_who_manages_nobody_cannot_create_an_organisation(): void
    {
        // Family member: level 1 on someone else's participant only.
        $family = $this->userWithLevel($this->participantFor(), 1);

        $this->actingAs($family)->get(route('medixa.team.index'))
            ->assertRedirect(route('medixa.participants.index'))->assertSessionHas('status');
        $this->actingAs($family)->post(route('medixa.team.store'), ['name' => 'Not allowed'])
            ->assertRedirect(route('medixa.participants.index'));
        $this->assertSame(0, Organisation::query()->count());
    }

    public function test_create_organisation_makes_owner_a_level_4_member_and_moves_participants(): void
    {
        $owner = $this->careUser();
        $mine = $this->participantFor($owner);
        $notMine = $this->participantFor();

        $this->actingAs($owner)->get(route('medixa.team.index'))->assertSee('Move my existing participants into it');

        $this->actingAs($owner)->post(route('medixa.team.store'), [
            'name' => 'Sunrise Care', 'abn' => '12 345 678 901', 'phone' => '0400 000 000', 'move_participants' => '1',
        ])->assertRedirect(route('medixa.team.index'))->assertSessionHasNoErrors();

        $organisation = Organisation::query()->firstOrFail();
        $this->assertSame('Sunrise Care', $organisation->name);
        $this->assertSame('12 345 678 901', $organisation->abn);
        $this->assertSame((int) $owner->id, (int) $organisation->owner_user_id);
        $this->assertSame(4, $organisation->levelOf($owner));
        $this->assertSame($organisation->id, (int) $mine->fresh()->organisation_id);
        $this->assertNull($notMine->fresh()->organisation_id);
        $this->assertTrue(AccessLog::query()->where('action', 'team_created')->exists());

        $this->actingAs($owner)->get(route('medixa.team.index'))
            ->assertOk()->assertSee('Sunrise Care')->assertSee($owner->email)->assertSee('Invite a team member');
    }

    public function test_create_without_moving_keeps_participants_out(): void
    {
        $owner = $this->careUser();
        $mine = $this->participantFor($owner);

        $this->actingAs($owner)->post(route('medixa.team.store'), ['name' => 'Solo'])->assertSessionHasNoErrors();

        $this->assertNull($mine->fresh()->organisation_id);
    }

    public function test_new_participant_created_by_org_manager_joins_the_organisation(): void
    {
        $owner = $this->careUser();
        $organisation = $this->orgWithOwner($owner);
        $manager = $this->member($organisation, 4);
        $worker = $this->member($organisation, 2);

        $this->assertSame($organisation->id, (int) $this->participantFor($owner)->organisation_id);
        $this->assertSame($organisation->id, (int) $this->participantFor($manager)->organisation_id);
        // A level-2 member does not manage the organisation, so their own participant stays out.
        $this->assertNull($this->participantFor($worker)->organisation_id);
    }

    public function test_invite_new_email_and_accept_makes_member(): void
    {
        Mail::fake();
        $owner = $this->careUser();
        $organisation = $this->orgWithOwner($owner);

        $this->actingAs($owner)->post(route('medixa.team.invitations.store'), ['email' => 'New.Staff@Example.com', 'level' => 2])
            ->assertRedirect()->assertSessionHasNoErrors();

        $invitation = Invitation::query()->firstOrFail();
        $this->assertSame($organisation->id, (int) $invitation->organisation_id);
        $this->assertNull($invitation->participant_id);
        $this->assertTrue($invitation->isTeamInvite());
        $this->assertSame('new.staff@example.com', $invitation->email);
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $m) => $m->hasTo('new.staff@example.com') && ! $m->granted
            && $m->isTeam() && str_contains($m->url, $invitation->token)
            && str_contains($m->envelope()->subject, 'join Sunrise Care'));
        $this->assertTrue(AccessLog::query()->where('action', 'team_invite')->exists());

        $this->actingAs($owner)->get(route('medixa.team.index'))->assertSee('new.staff@example.com');

        // Landing page then accept.
        $this->get(route('medixa.invitations.show', $invitation->token))->assertOk()->assertSee('join')->assertSee('Sunrise Care');

        $invitee = $this->careUser(['email' => 'new.staff@example.com']);
        $this->actingAs($invitee)->post(route('medixa.invitations.accept', $invitation->token))
            ->assertRedirect(route('medixa.team.index'));

        $this->assertSame(2, $organisation->levelOf($invitee));
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertTrue(AccessLog::query()->where('action', 'team_member_added')->exists());
    }

    public function test_team_mail_renders(): void
    {
        $organisation = $this->orgWithOwner();
        $html = InvitationMail::forTeam($organisation, 2, 'Pat', 'https://example.test/x')->render();

        $this->assertStringContainsString('join <strong>Sunrise Care</strong>', $html);
        $this->assertStringContainsString('Level 2', $html);
    }

    public function test_accepting_never_lowers_existing_level(): void
    {
        $organisation = $this->orgWithOwner();
        $user = $this->member($organisation, 3, ['email' => 'nurse@example.com']);
        $invitation = Invitation::query()->create(['organisation_id' => $organisation->id, 'email' => 'nurse@example.com', 'level' => 1]);

        $this->actingAs($user)->post(route('medixa.invitations.accept', $invitation->token))->assertRedirect();

        $this->assertSame(3, $organisation->levelOf($user));
    }

    public function test_existing_user_is_added_directly(): void
    {
        Mail::fake();
        $owner = $this->careUser();
        $organisation = $this->orgWithOwner($owner);
        $existing = $this->careUser(['email' => 'worker@example.com']);

        $this->actingAs($owner)->post(route('medixa.team.invitations.store'), ['email' => 'WORKER@example.com', 'level' => 2])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $organisation->levelOf($existing));
        $this->assertSame(0, Invitation::query()->count());
        Mail::assertSent(InvitationMail::class, fn (InvitationMail $m) => $m->hasTo('worker@example.com') && $m->granted && $m->isTeam());

        // Inviting again is refused.
        $this->actingAs($owner)->post(route('medixa.team.invitations.store'), ['email' => 'worker@example.com', 'level' => 3])
            ->assertSessionHasErrors('email');
    }

    public function test_member_level_applies_to_all_org_participants_and_dashboard(): void
    {
        $owner = $this->careUser();
        $organisation = $this->orgWithOwner($owner);
        $first = $this->participantFor($owner, ['first_name' => 'Ava', 'last_name' => 'Lee']);
        $second = $this->participantFor($owner, ['first_name' => 'Ben', 'last_name' => 'Ng']);
        $outside = Participant::factory()->create(['first_name' => 'Outside', 'last_name' => 'Person']);
        $worker = $this->member($organisation, 2);

        $perms = app(SectionPermissions::class);
        $this->assertSame(2, $perms->levelFor($worker, $first));
        $this->assertSame(2, $perms->levelFor($worker, $second));
        $this->assertNull($perms->levelFor($worker, $outside));

        $this->actingAs($worker)->get('/care')->assertOk()->assertSee('Ava Lee')->assertSee('Ben Ng')->assertDontSee('Outside Person');
    }

    public function test_participant_access_page_lists_organisation_members(): void
    {
        $owner = $this->careUser();
        $organisation = $this->orgWithOwner($owner);
        $participant = $this->participantFor($owner);
        $worker = $this->member($organisation, 2, ['email' => 'teamworker@example.com']);

        $this->actingAs($owner)->get(route('medixa.participants.access.index', $participant))
            ->assertOk()->assertSee('Via organisation: Sunrise Care')->assertSee('teamworker@example.com');
    }

    public function test_non_manager_cannot_manage_team(): void
    {
        $owner = $this->careUser();
        $organisation = $this->orgWithOwner($owner);
        $worker = $this->member($organisation, 3);
        $other = $this->member($organisation, 1);
        $otherMember = OrganisationMember::query()->where('user_id', $other->id)->firstOrFail();

        $this->actingAs($worker)->get(route('medixa.team.index'))->assertOk()
            ->assertSee($other->email)->assertDontSee('Invite a team member');
        $this->actingAs($worker)->post(route('medixa.team.invitations.store'), ['email' => 'x@example.com', 'level' => 1])->assertForbidden();
        $this->actingAs($worker)->put(route('medixa.team.members.update', $otherMember), ['level' => 4])->assertForbidden();
        $this->actingAs($worker)->delete(route('medixa.team.members.destroy', $otherMember))->assertForbidden();
        $this->actingAs($worker)->put(route('medixa.team.update'), ['name' => 'Hijack'])->assertForbidden();

        $this->assertSame(1, $otherMember->fresh()->level);
        $this->assertSame('Sunrise Care', $organisation->fresh()->name);
    }

    public function test_manager_changes_level_and_removes_member(): void
    {
        $owner = $this->careUser();
        $organisation = $this->orgWithOwner($owner);
        $worker = $this->member($organisation, 2);
        $member = OrganisationMember::query()->where('user_id', $worker->id)->firstOrFail();

        $this->actingAs($owner)->put(route('medixa.team.members.update', $member), ['level' => 3])->assertSessionHasNoErrors();
        $this->assertSame(3, $member->fresh()->level);
        $this->assertTrue(AccessLog::query()->where('action', 'team_member_changed')->exists());

        $this->actingAs($owner)->delete(route('medixa.team.members.destroy', $member))->assertSessionHasNoErrors();
        $this->assertNull($organisation->levelOf($worker));
        $this->assertTrue(AccessLog::query()->where('action', 'team_member_removed')->exists());
    }

    public function test_owner_cannot_be_removed_or_downgraded(): void
    {
        $owner = $this->careUser();
        $organisation = $this->orgWithOwner($owner);
        $manager = $this->member($organisation, 4);
        $ownerMember = OrganisationMember::query()->where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($manager)->put(route('medixa.team.members.update', $ownerMember), ['level' => 1])->assertSessionHasErrors('level');
        $this->actingAs($manager)->delete(route('medixa.team.members.destroy', $ownerMember))->assertSessionHasErrors('member');
        $this->actingAs($owner)->post(route('medixa.team.leave'))->assertSessionHasErrors('member');

        $this->assertSame(4, $organisation->levelOf($owner));
    }

    public function test_last_level_4_member_is_protected(): void
    {
        $owner = $this->careUser();
        $organisation = $this->orgWithOwner($owner);
        $manager = $this->member($organisation, 4);
        $managerMember = OrganisationMember::query()->where('user_id', $manager->id)->firstOrFail();
        // Legacy data: the owner's own membership row is gone, so $manager is the only level 4.
        OrganisationMember::query()->where('user_id', $owner->id)->delete();

        $this->actingAs($manager)->put(route('medixa.team.members.update', $managerMember), ['level' => 2])->assertSessionHasErrors('level');
        $this->actingAs($manager)->post(route('medixa.team.leave'))->assertSessionHasErrors('member');
        $this->assertSame(4, $managerMember->fresh()->level);

        // With another level-4 member, that member can lower it (nobody changes their own level).
        $second = $this->member($organisation, 4);
        $this->actingAs($second)->put(route('medixa.team.members.update', $managerMember), ['level' => 2])->assertSessionHasNoErrors();
        $this->assertSame(2, $managerMember->fresh()->level);
    }

    public function test_member_can_leave(): void
    {
        $owner = $this->careUser();
        $organisation = $this->orgWithOwner($owner);
        $participant = $this->participantFor($owner);
        $worker = $this->member($organisation, 2);

        $this->actingAs($worker)->get(route('medixa.team.index'))->assertSee('Leave organisation');
        $this->actingAs($worker)->post(route('medixa.team.leave'))->assertRedirect(route('medixa.team.index'));

        $this->assertNull($organisation->levelOf($worker));
        app(SectionPermissions::class)->forget();
        $this->assertNull(app(SectionPermissions::class)->levelFor($worker, $participant));
    }

    public function test_cancel_team_invitation(): void
    {
        $owner = $this->careUser();
        $organisation = $this->orgWithOwner($owner);
        $invitation = Invitation::query()->create(['organisation_id' => $organisation->id, 'email' => 'x@example.com', 'level' => 1]);

        $this->actingAs($owner)->delete(route('medixa.team.invitations.destroy', $invitation))->assertSessionHasNoErrors();
        $this->assertSame(0, Invitation::query()->count());
    }
}
