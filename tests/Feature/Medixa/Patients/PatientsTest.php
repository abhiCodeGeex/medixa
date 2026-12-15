<?php

namespace Tests\Feature\Medixa\Patients;

use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Patient;
use App\Models\Medixa\TemplateSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** Patients (internal name: patients): create, list, show, sections, files, archive. */
class PatientsTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_owner_creates_a_patient(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->get(route('medixa.patients.create'))->assertOk()->assertSee('Add patient');

        $response = $this->actingAs($owner)->post(route('medixa.patients.store'), [
            'first_name' => 'Jane', 'last_name' => 'Citizen', 'date_of_birth' => '1990-04-01',
            'status' => 'active', 'id_type' => 'qr_nfc',
        ]);

        $patient = Patient::query()->firstOrFail();
        $response->assertRedirect(route('medixa.patients.show', $patient));
        $this->assertSame($owner->id, (int) $patient->owner_user_id);
        $this->assertSame(0, $patient->accessGrants()->count());
        $this->assertTrue(AccessLog::query()->where('action', 'patient_created')->exists());
    }

    public function test_create_validates(): void
    {
        $this->actingAs($this->owner())
            ->post(route('medixa.patients.store'), ['first_name' => '', 'status' => 'bogus'])
            ->assertSessionHasErrors(['first_name', 'last_name', 'status', 'id_type']);
    }

    public function test_index_lists_only_accessible_patients_and_searches(): void
    {
        $owner = $this->owner();
        $this->patientFor($owner, ['first_name' => 'Alice', 'last_name' => 'Smith']);
        $shared = $this->patientFor($owner, ['first_name' => 'Bob', 'last_name' => 'Jones']);
        $this->patientFor(null, ['first_name' => 'Carol', 'last_name' => 'Hidden']);
        $carer = $this->userOf($owner, 'carer', false, [$shared]);

        $this->actingAs($owner)->get(route('medixa.patients.index'))->assertOk()
            ->assertSee('Alice Smith')->assertSee('Bob Jones')->assertDontSee('Carol Hidden')
            ->assertSee('Never')->assertSee('View profile')->assertSee('Add patient');

        $this->actingAs($carer)->get(route('medixa.patients.index'))->assertOk()
            ->assertSee('Bob Jones')->assertDontSee('Alice Smith')->assertDontSee('Your role')->assertDontSee('Add patient');

        $this->actingAs($owner)->get(route('medixa.patients.index', ['q' => 'ali smi']))->assertOk()
            ->assertSee('Alice Smith')->assertDontSee('Bob Jones');
    }

    public function test_outsider_gets_403_on_show(): void
    {
        $patient = $this->patientFor();

        $this->actingAs($this->owner())->get(route('medixa.patients.show', $patient))->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get(route('medixa.patients.show', $patient))->assertRedirect();
    }

    public function test_show_logs_view_and_respects_via(): void
    {
        $patient = $this->patientFor();

        $this->actingAs($patient->owner)
            ->get(route('medixa.patients.show', [$patient, 'via' => 'qr']))
            ->assertOk()->assertSee('PIN Settings')->assertSee('Edit Profile');

        $this->assertDatabaseHas('medixa_access_logs', ['patient_id' => $patient->id, 'action' => 'view', 'method' => 'qr']);
        $this->assertNotNull($patient->fresh()->last_accessed_at);
    }

    public function test_show_hides_sections_by_role(): void
    {
        $patient = $this->patientFor();
        $patient->section('diagnosis')->update(['visibility' => ['family' => false], 'data' => ['clinical_diagnoses' => 'Epilepsy']]);
        $patient->section('allergies')->update(['data' => ['adrenaline_autoinjector' => true, 'items' => [['allergen' => 'Peanuts']]]]);
        $family = $this->userWithLevel($patient, 1);

        $this->actingAs($family)->get(route('medixa.patients.show', $patient))->assertOk()
            ->assertSee('Peanuts')->assertSee('Yes')
            ->assertDontSee('Epilepsy')->assertDontSee('Clinical and behavioural diagnoses')
            ->assertDontSee('Section settings');

        $this->actingAs($family)->get(route('medixa.patients.sections.edit', [$patient, 'diagnosis']))->assertForbidden();
        $this->actingAs($family)->get(route('medixa.patients.sections.edit', [$patient, 'allergies']))->assertForbidden();
    }

    public function test_unknown_section_is_404(): void
    {
        $patient = $this->patientFor();

        $this->actingAs($patient->owner)->get(route('medixa.patients.sections.edit', [$patient, 'nope']))->assertNotFound();
        $this->actingAs($patient->owner)->get(route('medixa.patients.sections.edit', [$patient, 'care_notes']))->assertNotFound();
    }

    public function test_editor_edits_and_data_is_encrypted(): void
    {
        $patient = $this->patientFor();
        $viewer = $this->userWithLevel($patient, 2);
        $editor = $this->userWithLevel($patient, 3);

        $this->actingAs($viewer)->put(route('medixa.patients.sections.update', [$patient, 'diagnosis']), ['items' => [['triggers' => 'Noise']]])->assertForbidden();
        $this->actingAs($editor)->put(route('medixa.patients.sections.update', [$patient, 'diagnosis']), ['items' => [['triggers' => 'Noise']]])
            ->assertRedirect(route('medixa.patients.show', $patient).'#sec-diagnosis');

        $this->assertSame('Noise', $patient->section('diagnosis')->data['items'][0]['triggers']);
        $this->assertStringNotContainsString('Noise', (string) DB::table('medixa_patient_sections')->where('section_key', 'diagnosis')->value('data'));
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'edit_section', 'section_key' => 'diagnosis', 'user_id' => $editor->id]);
    }

    public function test_section_validation_honours_required_and_options(): void
    {
        $patient = $this->patientFor();

        $this->actingAs($patient->owner)
            ->put(route('medixa.patients.sections.update', [$patient, 'high_risk']), ['blood_type' => 'Z+', 'items' => [['risk_plan' => 'x']]])
            ->assertSessionHasErrors(['blood_type', 'items.0.condition']);
    }

    public function test_file_upload_download_and_remove(): void
    {
        Storage::fake('local');
        $patient = $this->patientFor();
        $owner = $patient->owner;

        $this->actingAs($owner)->put(route('medixa.patients.sections.update', [$patient, 'details']), [
            'documents' => [UploadedFile::fake()->create('care-plan.pdf', 200, 'application/pdf')],
        ])->assertRedirect();

        $files = $patient->section('details')->data['documents'];
        $this->assertCount(1, $files);
        $this->assertSame('care-plan.pdf', $files[0]['name']);
        Storage::disk('local')->assertExists($files[0]['path']);

        $this->actingAs($owner)->get(route('medixa.patients.show', $patient))->assertSee('care-plan.pdf');
        $this->actingAs($owner)->get(route('medixa.patients.sections.download', [$patient, 'details', 'documents', 0]))->assertOk();
        $this->actingAs($this->owner())->get(route('medixa.patients.sections.download', [$patient, 'details', 'documents', 0]))->assertForbidden();

        $this->actingAs($owner)->put(route('medixa.patients.sections.update', [$patient, 'details']), [
            'documents' => [UploadedFile::fake()->create('virus.exe', 10)],
        ])->assertSessionHasErrors('documents.0');

        $this->actingAs($owner)->put(route('medixa.patients.sections.update', [$patient, 'details']), [
            'remove_documents' => [0],
        ])->assertRedirect();
        $this->assertSame([], $patient->section('details')->data['documents']);
        Storage::disk('local')->assertMissing($files[0]['path']);
    }

    public function test_owner_updates_and_archives_patient(): void
    {
        $patient = $this->patientFor();
        $owner = $patient->owner;

        $this->actingAs($owner)->put(route('medixa.patients.update', $patient), [
            'first_name' => 'Renamed', 'last_name' => 'Person', 'status' => 'needs_attention', 'id_type' => 'qr',
        ])->assertRedirect(route('medixa.patients.show', $patient));
        $this->assertSame('Renamed', $patient->fresh()->first_name);
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'patient_updated']);

        $this->actingAs($owner)->delete(route('medixa.patients.destroy', $patient))->assertRedirect(route('medixa.patients.index'));
        $this->assertSoftDeleted('medixa_patients', ['id' => $patient->id]);
        $this->actingAs($owner)->get(route('medixa.patients.show', $patient))->assertNotFound();
    }

    public function test_clear_removes_section_data_and_files(): void
    {
        Storage::fake('local');
        $patient = $this->patientFor();
        $owner = $patient->owner;
        $this->actingAs($owner)->put(route('medixa.patients.sections.update', [$patient, 'details']), [
            'documents' => [UploadedFile::fake()->create('plan.pdf', 50, 'application/pdf')],
        ])->assertRedirect();
        $path = $patient->section('details')->data['documents'][0]['path'];

        $this->actingAs($owner)->get(route('medixa.patients.show', $patient))->assertOk()
            ->assertSee('action="'.route('medixa.patients.sections.destroy', [$patient, 'details']).'"', false)
            ->assertDontSee('action="'.route('medixa.patients.sections.destroy', [$patient, 'allergies']).'"', false);

        $viewer = $this->userWithLevel($patient, 2);
        $this->actingAs($viewer)->delete(route('medixa.patients.sections.destroy', [$patient, 'details']))->assertForbidden();

        $this->actingAs($owner)->delete(route('medixa.patients.sections.destroy', [$patient, 'details']))
            ->assertRedirect(route('medixa.patients.show', $patient).'#sec-details');
        $this->assertNull($patient->section('details')->data);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'edit_section', 'section_key' => 'details', 'detail' => 'Cleared']);
    }

    public function test_settings_reset_to_template_defaults(): void
    {
        $patient = $this->patientFor();
        $owner = $patient->owner;

        $this->actingAs($owner)->put(route('medixa.patients.settings.update', $patient), [
            'rows' => ['allergies' => 1], 'ticks' => ['allergies' => ['show' => 1, 'public' => 1]],
        ])->assertRedirect();
        $this->assertSame(['public' => true, 'family' => false, 'carer' => false, 'doctor' => false], $patient->section('allergies')->visibility);

        $this->actingAs($owner)->put(route('medixa.patients.settings.update', $patient), [
            'rows' => ['allergies' => 1], 'reset' => ['allergies' => 1],
        ])->assertRedirect();
        $this->assertNull($patient->section('allergies')->visibility);
    }

    public function test_template_order_and_ticks_apply(): void
    {
        TemplateSection::query()->create(['section_key' => 'red_alerts', 'sort' => 1, 'visibility' => ['public' => true]]);
        $patient = $this->patientFor();
        $patient->section('red_alerts')->update(['data' => ['items' => [['alert' => 'Wanders off']]]]);

        $this->assertSame('red_alerts', \App\Services\Medixa\SectionPermissions::sectionKeys()[0]);
        $this->get('/m/'.$patient->scan_token)->assertOk()->assertSee('Wanders off');
    }
}
