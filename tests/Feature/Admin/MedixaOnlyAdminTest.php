<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Filament\Resources\Medixa\Organisations\Pages\EditOrganisation;
use App\Filament\Resources\Medixa\Organisations\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Medixa\Participants\Pages\EditParticipant;
use App\Filament\Resources\Medixa\Participants\RelationManagers\AccessGrantsRelationManager;
use App\Mail\Medixa\InvitationMail;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\Organisation;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/** The admin panel with the ScanLink site switched off (Medixa's default). */
class MedixaOnlyAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function envOverrides(): array
    {
        return ['MEDIXA_SCANLINK_SITE' => 'false'];
    }

    private function admin(): User
    {
        return User::factory()->create(['admin_role' => AdminRole::Admin]);
    }

    public function test_the_admin_home_and_menu_are_medixa_only(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/dashboard')->assertSuccessful()
            ->assertSee('Medixa admin')
            ->assertSee('Participant template')
            ->assertSee('Card &amp; wristband orders', false)
            ->assertDontSee('Add Client')
            ->assertDontSee('Manage Code Order')
            ->assertDontSee('Reseller Codes')
            ->assertDontSee('Code Pricing');

        // ScanLink admin areas are not registered at all.
        $this->get('/admin/clients')->assertNotFound();
        $this->get('/admin/code-pricing')->assertNotFound();
        // Medixa areas still work.
        $this->get('/admin/medixa/participants')->assertSuccessful();
        $this->get('/admin/medixa/template')->assertSuccessful();
    }

    public function test_admin_invites_a_new_person_to_a_participant_by_email(): void
    {
        Mail::fake();
        $participant = Participant::factory()->create();
        $this->actingAs($this->admin());

        Livewire::test(AccessGrantsRelationManager::class, ['ownerRecord' => $participant, 'pageClass' => EditParticipant::class])
            ->callAction(TestAction::make('inviteByEmail')->table(), ['email' => 'New.Person@Example.com', 'level' => 2])
            ->assertHasNoErrors()
            ->assertNotified('Invitation sent to new.person@example.com. They get access once they create an account and accept.');

        $invitation = Invitation::query()->where('email', 'new.person@example.com')->firstOrFail();
        $this->assertSame($participant->id, (int) $invitation->participant_id);
        $this->assertSame(2, (int) $invitation->level);
        Mail::assertSent(InvitationMail::class, fn ($mail) => $mail->hasTo('new.person@example.com'));
    }

    public function test_admin_invite_for_an_existing_account_grants_access_straight_away(): void
    {
        Mail::fake();
        $participant = Participant::factory()->create();
        $existing = User::factory()->portal()->create(['email' => 'carer@example.com']);
        $this->actingAs($this->admin());

        $manager = fn () => Livewire::test(AccessGrantsRelationManager::class, ['ownerRecord' => $participant, 'pageClass' => EditParticipant::class]);

        $manager()->callAction(TestAction::make('inviteByEmail')->table(), ['email' => 'carer@example.com', 'level' => 3]);
        $this->assertSame(3, ParticipantAccess::query()->where('participant_id', $participant->id)->where('user_id', $existing->id)->value('level'));
        $this->assertSame(0, Invitation::query()->count());

        // A second invite for the same person is refused, not duplicated.
        $manager()->callAction(TestAction::make('inviteByEmail')->table(), ['email' => 'carer@example.com', 'level' => 1])
            ->assertNotified('That person already has access. Change their level in the list instead.');
        $this->assertSame(3, ParticipantAccess::query()->where('participant_id', $participant->id)->where('user_id', $existing->id)->value('level'));
    }

    public function test_admin_sees_and_cancels_pending_invitations(): void
    {
        Mail::fake();
        $participant = Participant::factory()->create();
        $owner = User::factory()->portal()->create();
        $organisation = Organisation::createFor($owner, 'Sunrise Care');
        $admin = $this->admin();
        $this->actingAs($admin);

        $inviter = app(\App\Services\Medixa\AdminInviter::class);
        $inviter->toParticipant($participant, 'pending.person@example.com', 1, $admin);
        $inviter->toOrganisation($organisation, 'pending.staff@example.com', 2, $admin);
        $participantInvite = Invitation::query()->where('email', 'pending.person@example.com')->firstOrFail();

        Livewire::test(\App\Filament\Resources\Medixa\Participants\RelationManagers\PendingInvitationsRelationManager::class,
            ['ownerRecord' => $participant, 'pageClass' => EditParticipant::class])
            ->assertCanSeeTableRecords([$participantInvite])
            ->callAction(TestAction::make('cancel')->table($participantInvite))
            ->assertNotified('Invitation to pending.person@example.com cancelled.');
        $this->assertDatabaseMissing('medixa_invitations', ['id' => $participantInvite->id]);

        $teamInvite = Invitation::query()->where('email', 'pending.staff@example.com')->firstOrFail();
        Livewire::test(\App\Filament\Resources\Medixa\Organisations\RelationManagers\PendingInvitationsRelationManager::class,
            ['ownerRecord' => $organisation, 'pageClass' => EditOrganisation::class])
            ->assertCanSeeTableRecords([$teamInvite]);
    }

    public function test_admin_invites_a_new_team_member_by_email(): void
    {
        Mail::fake();
        $owner = User::factory()->portal()->create();
        $organisation = Organisation::createFor($owner, 'Sunrise Care');
        $this->actingAs($this->admin());

        Livewire::test(MembersRelationManager::class, ['ownerRecord' => $organisation, 'pageClass' => EditOrganisation::class])
            ->callAction(TestAction::make('inviteByEmail')->table(), ['email' => 'worker@example.com', 'level' => 2])
            ->assertHasNoErrors();

        $invitation = Invitation::query()->where('email', 'worker@example.com')->firstOrFail();
        $this->assertSame($organisation->id, (int) $invitation->organisation_id);
        $this->assertNull($invitation->participant_id);
        Mail::assertSent(InvitationMail::class, fn ($mail) => $mail->hasTo('worker@example.com'));
    }
}
