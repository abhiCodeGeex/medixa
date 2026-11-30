<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Filament\Resources\Medixa\AccessLogs\Pages\ListAccessLogs;
use App\Filament\Resources\Medixa\CareUsers\Pages\ListCareUsers;
use App\Filament\Resources\Medixa\Participants\Pages\EditParticipant;
use App\Filament\Resources\Medixa\Participants\Pages\ListParticipants;
use App\Filament\Resources\Medixa\Participants\Pages\ViewParticipant;
use App\Filament\Resources\Medixa\Participants\RelationManagers\AccessGrantsRelationManager;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\Medixa\ParticipantSection;
use App\Models\User;
use App\Notifications\Medixa\ResetPasswordNotification;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class MedixaAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['admin_role' => AdminRole::Admin]);
    }

    public function test_admin_can_list_participants_care_users_and_logs(): void
    {
        $participant = Participant::factory()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
        AccessLog::query()->create(['participant_id' => $participant->id, 'action' => 'scan', 'method' => 'qr', 'ip' => '10.0.0.1']);

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/participants')->assertSuccessful()->assertSee('Lovelace');
        $this->get('/admin/medixa/care-users')->assertSuccessful()->assertSee($participant->owner->email);
        $this->get('/admin/medixa/access-logs')->assertSuccessful()->assertSee('Public scan');

        Livewire::test(ListParticipants::class)->assertCanSeeTableRecords([$participant]);
        Livewire::test(ListCareUsers::class)->assertCanSeeTableRecords([$participant->owner]);
        Livewire::test(ListAccessLogs::class)->assertSuccessful();
    }

    public function test_portal_user_cannot_reach_medixa_admin_pages(): void
    {
        $portal = User::factory()->portal()->create();

        $this->actingAs($portal);

        $this->get('/admin/medixa/participants')->assertForbidden();
        $this->get('/admin/medixa/care-users')->assertForbidden();
        $this->get('/admin/medixa/access-logs')->assertForbidden();
    }

    public function test_support_admin_cannot_see_medixa_resources(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => AdminRole::Support]));

        $this->get('/admin/medixa/participants')->assertForbidden();
    }

    public function test_reset_two_factor_clears_both_columns_and_logs(): void
    {
        $careUser = User::factory()->portal()->create();
        $careUser->forceFill([
            'app_authentication_secret' => 'SECRETSECRETSECRET',
            'app_authentication_recovery_codes' => ['hash-1', 'hash-2'],
        ])->save();

        $this->actingAs($this->admin());

        Livewire::test(ListCareUsers::class)
            ->assertDontSeeHtml('SECRETSECRETSECRET')
            ->callTableAction('resetTwoFactor', $careUser)
            ->assertHasNoTableActionErrors();

        $fresh = $careUser->fresh();
        $this->assertNull($fresh->getRawOriginal('app_authentication_secret'));
        $this->assertNull($fresh->getRawOriginal('app_authentication_recovery_codes'));
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'two_factor_reset', 'participant_id' => null]);
    }

    public function test_mark_email_verified_and_send_reset_link(): void
    {
        Notification::fake();
        $careUser = User::factory()->portal()->unverified()->create();

        $this->actingAs($this->admin());

        Livewire::test(ListCareUsers::class)
            ->callTableAction('markEmailVerified', $careUser)
            ->callTableAction('sendPasswordReset', $careUser);

        $this->assertNotNull($careUser->fresh()->email_verified_at);
        Notification::assertSentTo($careUser, ResetPasswordNotification::class);
    }

    public function test_access_relation_blocks_removing_or_downgrading_last_manager(): void
    {
        $participant = Participant::factory()->create();
        $managerGrant = ParticipantAccess::query()->where('participant_id', $participant->id)->firstOrFail();
        $this->assertSame(4, $managerGrant->level);

        $this->actingAs($this->admin());

        $manager = fn () => Livewire::test(AccessGrantsRelationManager::class, [
            'ownerRecord' => $participant,
            'pageClass' => EditParticipant::class,
        ]);

        $manager()
            ->callAction(TestAction::make(DeleteAction::class)->table($managerGrant))
            ->assertNotified('This is the last level 4 manager.');
        $this->assertDatabaseHas('medixa_participant_user', ['id' => $managerGrant->id, 'level' => 4]);

        $manager()
            ->callAction(TestAction::make(EditAction::class)->table($managerGrant), ['level' => 1])
            ->assertNotified('This is the last level 4 manager.');
        $this->assertSame(4, $managerGrant->fresh()->level);

        // With a second manager, the first can be downgraded and removed.
        $other = User::factory()->portal()->create();
        ParticipantAccess::query()->create(['participant_id' => $participant->id, 'user_id' => $other->id, 'level' => 4]);

        $manager()->callAction(TestAction::make(EditAction::class)->table($managerGrant), ['level' => 2]);
        $this->assertSame(2, $managerGrant->fresh()->level);

        $manager()->callAction(TestAction::make(DeleteAction::class)->table($managerGrant));
        $this->assertDatabaseMissing('medixa_participant_user', ['id' => $managerGrant->id]);
    }

    public function test_deactivate_and_reactivate_id(): void
    {
        $participant = Participant::factory()->create(['id_active' => true]);

        $this->actingAs($this->admin());

        Livewire::test(ViewParticipant::class, ['record' => $participant->getKey()])
            ->callAction('deactivateId');

        $this->assertFalse($participant->fresh()->id_active);
        $this->assertDatabaseHas('medixa_access_logs', ['participant_id' => $participant->id, 'action' => 'id_changed']);

        Livewire::test(ViewParticipant::class, ['record' => $participant->getKey()])
            ->callAction('reactivateId');

        $this->assertTrue($participant->fresh()->id_active);
    }

    public function test_view_page_renders_no_section_data_or_care_note_body(): void
    {
        $participant = Participant::factory()->create(['first_name' => 'Grace']);
        ParticipantSection::query()->create([
            'participant_id' => $participant->id,
            'section_key' => 'allergies',
            'data' => ['allergies' => 'PEANUT-SECRET-ALLERGY'],
        ]);
        CareNote::query()->create([
            'participant_id' => $participant->id,
            'body' => 'CARE-NOTE-SECRET-BODY',
        ]);

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/participants/'.$participant->id)
            ->assertSuccessful()
            ->assertSee('Grace')
            ->assertDontSee('PEANUT-SECRET-ALLERGY')
            ->assertDontSee('CARE-NOTE-SECRET-BODY');

        $this->get('/admin/medixa/participants/'.$participant->id.'/edit')
            ->assertSuccessful()
            ->assertDontSee('PEANUT-SECRET-ALLERGY')
            ->assertDontSee('CARE-NOTE-SECRET-BODY');
    }

    public function test_edit_saves_and_new_owner_gets_manager_level(): void
    {
        $participant = Participant::factory()->create(['status' => 'active']);
        $newOwner = User::factory()->portal()->create();

        $this->actingAs($this->admin());

        Livewire::test(EditParticipant::class, ['record' => $participant->getKey()])
            ->fillForm(['status' => 'needs_attention', 'owner_user_id' => $newOwner->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('needs_attention', $participant->fresh()->status);
        $this->assertDatabaseHas('medixa_participant_user', ['participant_id' => $participant->id, 'user_id' => $newOwner->id, 'level' => 4]);
    }

    public function test_trashed_participant_can_be_restored(): void
    {
        $participant = Participant::factory()->create();
        $participant->delete();

        $this->actingAs($this->admin());

        Livewire::test(ViewParticipant::class, ['record' => $participant->getKey()])
            ->callAction('restore');

        $this->assertFalse($participant->fresh()->trashed());
    }
}
