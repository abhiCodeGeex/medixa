<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Filament\Resources\Medixa\AccessLogs\Pages\ListAccessLogs;
use App\Filament\Resources\Medixa\Patients\Pages\EditPatient;
use App\Filament\Resources\Medixa\Patients\Pages\ListPatients;
use App\Filament\Resources\Medixa\Patients\Pages\ViewPatient;
use App\Filament\Resources\Medixa\Patients\Schemas\PatientForm;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Patient;
use App\Models\Medixa\PatientSection;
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
        $patient = Patient::factory()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
        AccessLog::query()->create(['patient_id' => $patient->id, 'action' => 'scan', 'method' => 'qr', 'ip' => '10.0.0.1']);

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/patients')->assertSuccessful()
            ->assertSee('Lovelace')
            ->assertSee('Patients')
            ->assertSee($patient->owner->name);
        $this->get('/admin/medixa/access-logs')->assertSuccessful()->assertSee('Public scan')->assertSee('Patient');

        Livewire::test(ListPatients::class)->assertCanSeeTableRecords([$patient]);
        Livewire::test(ListAccessLogs::class)->assertSuccessful();
    }

    public function test_portal_user_cannot_reach_medixa_admin_pages(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/admin/medixa/patients')->assertForbidden();
        $this->get('/admin/medixa/owners')->assertForbidden();
        $this->get('/admin/medixa/access-logs')->assertForbidden();
    }

    public function test_support_admin_cannot_see_medixa_resources(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => AdminRole::Support]));

        $this->get('/admin/medixa/patients')->assertForbidden();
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
        $patient = Patient::factory()->create(['id_active' => true]);

        $this->actingAs($this->admin());

        Livewire::test(ViewPatient::class, ['record' => $patient->getKey()])
            ->callAction('deactivateId');

        $this->assertFalse($patient->fresh()->id_active);
        $this->assertDatabaseHas('medixa_access_logs', ['patient_id' => $patient->id, 'action' => 'id_changed']);

        Livewire::test(ViewPatient::class, ['record' => $patient->getKey()])
            ->callAction('reactivateId');

        $this->assertTrue($patient->fresh()->id_active);
    }

    public function test_view_page_shows_owner_and_users_but_no_section_data_or_care_note_body(): void
    {
        $patient = Patient::factory()->create(['first_name' => 'Grace']);
        $doctor = User::factory()->careUser($patient->owner, 'doctor', true)->create(['name' => 'Dr Hopper']);
        $patient->syncUsers([$doctor->id]);
        PatientSection::query()->create([
            'patient_id' => $patient->id,
            'section_key' => 'allergies',
            'data' => ['items' => [['allergen' => 'PEANUT-SECRET-ALLERGY']]],
        ]);
        CareNote::query()->create([
            'patient_id' => $patient->id,
            'body' => 'CARE-NOTE-SECRET-BODY',
        ]);

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/patients/'.$patient->id)
            ->assertSuccessful()
            ->assertSee('Grace')
            ->assertSee($patient->owner->email)
            ->assertSee('Dr Hopper')
            ->assertSee('Doctor')
            ->assertDontSee('PEANUT-SECRET-ALLERGY')
            ->assertDontSee('CARE-NOTE-SECRET-BODY');

        $this->get('/admin/medixa/patients/'.$patient->id.'/edit')
            ->assertSuccessful()
            ->assertDontSee('PEANUT-SECRET-ALLERGY')
            ->assertDontSee('CARE-NOTE-SECRET-BODY');
    }

    public function test_edit_assigns_users_of_the_owner_only(): void
    {
        $patient = Patient::factory()->create(['status' => 'active']);
        $owner = $patient->owner;
        $carer = User::factory()->careUser($owner, 'carer')->create();
        $family = User::factory()->careUser($owner, 'family')->create();
        $stranger = User::factory()->careUser(User::factory()->owner()->create(), 'doctor')->create();

        $this->actingAs($this->admin());

        Livewire::test(EditPatient::class, ['record' => $patient->getKey()])
            ->assertFormSet(['assigned_users' => []])
            ->assertFormFieldExists('assigned_users', fn ($field): bool => $field->getOptions() == [
                $carer->id => PatientForm::userLabel($carer),
                $family->id => PatientForm::userLabel($family),
            ])
            ->fillForm(['status' => 'needs_attention', 'assigned_users' => [$carer->id, $family->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('needs_attention', $patient->fresh()->status);
        $this->assertEqualsCanonicalizing([$carer->id, $family->id], $patient->users()->pluck('users.id')->all());

        // A user of another owner is not an option: the form refuses them.
        Livewire::test(EditPatient::class, ['record' => $patient->getKey()])
            ->assertFormSet(fn (array $state): bool => count($state['assigned_users']) === 2)
            ->set('data.assigned_users', [(string) $stranger->id])
            ->call('save')
            ->assertHasFormErrors(['assigned_users.0']);
        $this->assertSame(2, $patient->users()->count());

        Livewire::test(EditPatient::class, ['record' => $patient->getKey()])
            ->set('data.assigned_users', [(string) $family->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$family->id], $patient->users()->pluck('users.id')->all());
    }

    public function test_view_page_shows_each_users_role(): void
    {
        $patient = Patient::factory()->create();
        $user = User::factory()->careUser($patient->owner, 'doctor', true)->create(['name' => 'Robin Role']);
        $patient->syncUsers([$user->id]);

        $this->actingAs($this->admin());

        $this->get('/admin/medixa/patients/'.$patient->id)
            ->assertSuccessful()
            ->assertSee('Robin Role')
            ->assertSee('Doctor, Edit Profile');
    }

    public function test_changing_the_owner_drops_the_old_owners_users(): void
    {
        $patient = Patient::factory()->create();
        $carer = User::factory()->careUser($patient->owner, 'carer')->create();
        $patient->syncUsers([$carer->id]);
        $newOwner = User::factory()->owner()->create();

        $this->actingAs($this->admin());

        Livewire::test(EditPatient::class, ['record' => $patient->getKey()])
            ->fillForm(['owner_user_id' => $newOwner->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($newOwner->id, (int) $patient->fresh()->owner_user_id);
        $this->assertSame(0, $patient->users()->count());
    }

    public function test_trashed_patient_can_be_restored(): void
    {
        $patient = Patient::factory()->create();
        $patient->delete();

        $this->actingAs($this->admin());

        Livewire::test(ViewPatient::class, ['record' => $patient->getKey()])
            ->callAction('restore');

        $this->assertFalse($patient->fresh()->trashed());
    }
}
