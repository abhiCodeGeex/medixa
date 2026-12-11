<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Filament\Resources\Medixa\AccessLogs\Pages\ListAccessLogs;
use App\Filament\Resources\Medixa\Participants\Pages\EditParticipant;
use App\Filament\Resources\Medixa\Participants\Pages\ListParticipants;
use App\Filament\Resources\Medixa\Participants\Pages\ViewParticipant;
use App\Filament\Resources\Medixa\Participants\Schemas\ParticipantForm;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Admin: Patients resource (owner + assigned users) and the access log. */
class MedixaAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['admin_role' => AdminRole::Admin]);
    }

    public function test_admin_can_list_patients_and_logs(): void
    {
        $participant = Participant::factory()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
        AccessLog::query()->create(['participant_id' => $participant->id, 'action' => 'scan', 'method' => 'qr', 'ip' => '10.0.0.1']);

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/participants')->assertSuccessful()
            ->assertSee('Lovelace')
            ->assertSee('Patients')
            ->assertSee($participant->owner->name);
        $this->get('/admin/medixa/access-logs')->assertSuccessful()->assertSee('Public scan')->assertSee('Patient');

        Livewire::test(ListParticipants::class)->assertCanSeeTableRecords([$participant]);
        Livewire::test(ListAccessLogs::class)->assertSuccessful();
    }

    public function test_portal_user_cannot_reach_medixa_admin_pages(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/admin/medixa/participants')->assertForbidden();
        $this->get('/admin/medixa/owners')->assertForbidden();
        $this->get('/admin/medixa/access-logs')->assertForbidden();
    }

    public function test_support_admin_cannot_see_medixa_resources(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => AdminRole::Support]));

        $this->get('/admin/medixa/participants')->assertForbidden();
        $this->get('/admin/medixa/owners')->assertForbidden();
    }

    public function test_removed_resources_are_gone(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/medixa/care-users')->assertNotFound();
        $this->get('/admin/medixa/organisations')->assertNotFound();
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

    public function test_view_page_shows_owner_and_users_but_no_section_data_or_care_note_body(): void
    {
        $participant = Participant::factory()->create(['first_name' => 'Grace']);
        $doctor = User::factory()->careUser($participant->owner, 'doctor', true)->create(['name' => 'Dr Hopper']);
        $participant->syncUsers([$doctor->id]);
        ParticipantSection::query()->create([
            'participant_id' => $participant->id,
            'section_key' => 'allergies',
            'data' => ['items' => [['allergen' => 'PEANUT-SECRET-ALLERGY']]],
        ]);
        CareNote::query()->create([
            'participant_id' => $participant->id,
            'body' => 'CARE-NOTE-SECRET-BODY',
        ]);

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/participants/'.$participant->id)
            ->assertSuccessful()
            ->assertSee('Grace')
            ->assertSee($participant->owner->email)
            ->assertSee('Dr Hopper')
            ->assertSee('Doctor')
            ->assertDontSee('PEANUT-SECRET-ALLERGY')
            ->assertDontSee('CARE-NOTE-SECRET-BODY');

        $this->get('/admin/medixa/participants/'.$participant->id.'/edit')
            ->assertSuccessful()
            ->assertDontSee('PEANUT-SECRET-ALLERGY')
            ->assertDontSee('CARE-NOTE-SECRET-BODY');
    }

    public function test_edit_assigns_users_of_the_owner_only(): void
    {
        $participant = Participant::factory()->create(['status' => 'active']);
        $owner = $participant->owner;
        $carer = User::factory()->careUser($owner, 'carer')->create();
        $family = User::factory()->careUser($owner, 'family')->create();
        $stranger = User::factory()->careUser(User::factory()->owner()->create(), 'doctor')->create();

        $this->actingAs($this->admin());

        Livewire::test(EditParticipant::class, ['record' => $participant->getKey()])
            ->assertFormSet(['assigned_users' => []])
            ->assertFormFieldExists('assigned_users', fn ($field): bool => $field->getOptions() == [
                $carer->id => ParticipantForm::userLabel($carer),
                $family->id => ParticipantForm::userLabel($family),
            ])
            ->fillForm(['status' => 'needs_attention', 'assigned_users' => [$carer->id, $family->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('needs_attention', $participant->fresh()->status);
        $this->assertEqualsCanonicalizing([$carer->id, $family->id], $participant->users()->pluck('users.id')->all());

        // A user of another owner is not an option: the form refuses them.
        Livewire::test(EditParticipant::class, ['record' => $participant->getKey()])
            ->assertFormSet(fn (array $state): bool => count($state['assigned_users']) === 2)
            ->set('data.assigned_users', [(string) $stranger->id])
            ->call('save')
            ->assertHasFormErrors(['assigned_users.0']);
        $this->assertSame(2, $participant->users()->count());

        Livewire::test(EditParticipant::class, ['record' => $participant->getKey()])
            ->set('data.assigned_users', [(string) $family->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$family->id], $participant->users()->pluck('users.id')->all());
    }

    public function test_view_page_shows_each_users_role(): void
    {
        $participant = Participant::factory()->create();
        $user = User::factory()->careUser($participant->owner, 'doctor', true)->create(['name' => 'Robin Role']);
        $participant->syncUsers([$user->id]);

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/participants/'.$participant->id)
            ->assertSuccessful()
            ->assertSee('Robin Role')
            ->assertSee('Doctor, Edit Profile');
    }

    public function test_changing_the_owner_drops_the_old_owners_users(): void
    {
        $participant = Participant::factory()->create();
        $carer = User::factory()->careUser($participant->owner, 'carer')->create();
        $participant->syncUsers([$carer->id]);
        $newOwner = User::factory()->owner()->create();

        $this->actingAs($this->admin());

        Livewire::test(EditParticipant::class, ['record' => $participant->getKey()])
            ->fillForm(['owner_user_id' => $newOwner->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($newOwner->id, (int) $participant->fresh()->owner_user_id);
        $this->assertSame(0, $participant->users()->count());
    }

    public function test_trashed_patient_can_be_restored(): void
    {
        $participant = Participant::factory()->create();
        $participant->delete();

        $this->actingAs($this->admin());

        Livewire::test(ViewParticipant::class, ['record' => $participant->getKey()])
            ->callAction('restore');

        $this->assertFalse($participant->fresh()->trashed());
    }
}
