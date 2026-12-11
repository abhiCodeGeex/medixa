<?php

namespace Tests\Feature\Medixa\Participants;

use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Participant;
use App\Models\Medixa\TemplateSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** Patients (internal name: participants): create, list, show, sections, files, archive. */
class ParticipantsTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_owner_creates_a_patient(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->get(route('medixa.participants.create'))->assertOk()->assertSee('Add patient');

        $response = $this->actingAs($owner)->post(route('medixa.participants.store'), [
            'first_name' => 'Jane', 'last_name' => 'Citizen', 'date_of_birth' => '1990-04-01',
            'status' => 'active', 'id_type' => 'qr_nfc',
        ]);

        $participant = Participant::query()->firstOrFail();
        $response->assertRedirect(route('medixa.participants.show', $participant));
        $this->assertSame($owner->id, (int) $participant->owner_user_id);
        $this->assertSame(0, $participant->accessGrants()->count());
        $this->assertTrue(AccessLog::query()->where('action', 'participant_created')->exists());
    }

    public function test_create_validates(): void
    {
        $this->actingAs($this->owner())
            ->post(route('medixa.participants.store'), ['first_name' => '', 'status' => 'bogus'])
            ->assertSessionHasErrors(['first_name', 'last_name', 'status', 'id_type']);
    }

    public function test_index_lists_only_accessible_patients_and_searches(): void
    {
        $owner = $this->owner();
        $this->participantFor($owner, ['first_name' => 'Alice', 'last_name' => 'Smith']);
        $shared = $this->participantFor($owner, ['first_name' => 'Bob', 'last_name' => 'Jones']);
        $this->participantFor(null, ['first_name' => 'Carol', 'last_name' => 'Hidden']);
        $carer = $this->userOf($owner, 'carer', false, [$shared]);

        $this->actingAs($owner)->get(route('medixa.participants.index'))->assertOk()
            ->assertSee('Alice Smith')->assertSee('Bob Jones')->assertDontSee('Carol Hidden')
            ->assertSee('Never')->assertSee('View profile')->assertSee('Add patient');

        $this->actingAs($carer)->get(route('medixa.participants.index'))->assertOk()
            ->assertSee('Bob Jones')->assertDontSee('Alice Smith')->assertSee('Your role: Carer')->assertDontSee('Add patient');

        $this->actingAs($owner)->get(route('medixa.participants.index', ['q' => 'ali smi']))->assertOk()
            ->assertSee('Alice Smith')->assertDontSee('Bob Jones');
    }

    public function test_outsider_gets_403_on_show(): void
    {
        $participant = $this->participantFor();

        $this->actingAs($this->owner())->get(route('medixa.participants.show', $participant))->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get(route('medixa.participants.show', $participant))->assertRedirect();
    }

    public function test_show_logs_view_and_respects_via(): void
    {
        $participant = $this->participantFor();

        $this->actingAs($participant->owner)
            ->get(route('medixa.participants.show', [$participant, 'via' => 'qr']))
            ->assertOk()->assertSee('Section settings')->assertSee('Edit patient');

        $this->assertDatabaseHas('medixa_access_logs', ['participant_id' => $participant->id, 'action' => 'view', 'method' => 'qr']);
        $this->assertNotNull($participant->fresh()->last_accessed_at);
    }

    public function test_show_hides_sections_by_role(): void
    {
        $participant = $this->participantFor();
        $participant->section('diagnosis')->update(['visibility' => ['family' => false], 'data' => ['clinical_diagnoses' => 'Epilepsy']]);
        $participant->section('allergies')->update(['data' => ['adrenaline_autoinjector' => true, 'items' => [['allergen' => 'Peanuts']]]]);
        $family = $this->userWithLevel($participant, 1);

        $this->actingAs($family)->get(route('medixa.participants.show', $participant))->assertOk()
            ->assertSee('Peanuts')->assertSee('Yes')
            ->assertDontSee('Epilepsy')->assertDontSee('Clinical and behavioural diagnoses')
            ->assertDontSee('Section settings');

        $this->actingAs($family)->get(route('medixa.participants.sections.edit', [$participant, 'diagnosis']))->assertForbidden();
        $this->actingAs($family)->get(route('medixa.participants.sections.edit', [$participant, 'allergies']))->assertForbidden();
    }

    public function test_unknown_section_is_404(): void
    {
        $participant = $this->participantFor();

        $this->actingAs($participant->owner)->get(route('medixa.participants.sections.edit', [$participant, 'nope']))->assertNotFound();
        $this->actingAs($participant->owner)->get(route('medixa.participants.sections.edit', [$participant, 'care_notes']))->assertNotFound();
    }

    public function test_editor_edits_and_data_is_encrypted(): void
    {
        $participant = $this->participantFor();
        $viewer = $this->userWithLevel($participant, 2);
        $editor = $this->userWithLevel($participant, 3);

        $this->actingAs($viewer)->put(route('medixa.participants.sections.update', [$participant, 'diagnosis']), ['triggers' => 'Noise'])->assertForbidden();
        $this->actingAs($editor)->put(route('medixa.participants.sections.update', [$participant, 'diagnosis']), ['triggers' => 'Noise'])
            ->assertRedirect(route('medixa.participants.show', $participant));

        $this->assertSame('Noise', $participant->section('diagnosis')->data['triggers']);
        $this->assertStringNotContainsString('Noise', (string) DB::table('medixa_participant_sections')->where('section_key', 'diagnosis')->value('data'));
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'edit_section', 'section_key' => 'diagnosis', 'user_id' => $editor->id]);
    }

    public function test_section_validation_honours_required_and_options(): void
    {
        $participant = $this->participantFor();

        $this->actingAs($participant->owner)
            ->put(route('medixa.participants.sections.update', [$participant, 'high_risk']), ['blood_type' => 'Z+', 'items' => [['risk_plan' => 'x']]])
            ->assertSessionHasErrors(['blood_type', 'items.0.condition']);
    }

    public function test_file_upload_download_and_remove(): void
    {
        Storage::fake('local');
        $participant = $this->participantFor();
        $owner = $participant->owner;

        $this->actingAs($owner)->put(route('medixa.participants.sections.update', [$participant, 'details']), [
            'documents' => [UploadedFile::fake()->create('care-plan.pdf', 200, 'application/pdf')],
        ])->assertRedirect();

        $files = $participant->section('details')->data['documents'];
        $this->assertCount(1, $files);
        $this->assertSame('care-plan.pdf', $files[0]['name']);
        Storage::disk('local')->assertExists($files[0]['path']);

        $this->actingAs($owner)->get(route('medixa.participants.show', $participant))->assertSee('care-plan.pdf');
        $this->actingAs($owner)->get(route('medixa.participants.sections.download', [$participant, 'details', 'documents', 0]))->assertOk();
        $this->actingAs($this->owner())->get(route('medixa.participants.sections.download', [$participant, 'details', 'documents', 0]))->assertForbidden();

        $this->actingAs($owner)->put(route('medixa.participants.sections.update', [$participant, 'details']), [
            'documents' => [UploadedFile::fake()->create('virus.exe', 10)],
        ])->assertSessionHasErrors('documents.0');

        $this->actingAs($owner)->put(route('medixa.participants.sections.update', [$participant, 'details']), [
            'remove_documents' => [0],
        ])->assertRedirect();
        $this->assertSame([], $participant->section('details')->data['documents']);
        Storage::disk('local')->assertMissing($files[0]['path']);
    }

    public function test_owner_updates_and_archives_patient(): void
    {
        $participant = $this->participantFor();
        $owner = $participant->owner;

        $this->actingAs($owner)->put(route('medixa.participants.update', $participant), [
            'first_name' => 'Renamed', 'last_name' => 'Person', 'status' => 'needs_attention', 'id_type' => 'qr',
        ])->assertRedirect(route('medixa.participants.show', $participant));
        $this->assertSame('Renamed', $participant->fresh()->first_name);
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'participant_updated']);

        $this->actingAs($owner)->delete(route('medixa.participants.destroy', $participant))->assertRedirect(route('medixa.participants.index'));
        $this->assertSoftDeleted('medixa_participants', ['id' => $participant->id]);
        $this->actingAs($owner)->get(route('medixa.participants.show', $participant))->assertNotFound();
    }

    public function test_clear_removes_section_data_and_files(): void
    {
        Storage::fake('local');
        $participant = $this->participantFor();
        $owner = $participant->owner;
        $this->actingAs($owner)->put(route('medixa.participants.sections.update', [$participant, 'details']), [
            'documents' => [UploadedFile::fake()->create('plan.pdf', 50, 'application/pdf')],
        ])->assertRedirect();
        $path = $participant->section('details')->data['documents'][0]['path'];

        $this->actingAs($owner)->get(route('medixa.participants.show', $participant))->assertOk()
            ->assertSee('action="'.route('medixa.participants.sections.destroy', [$participant, 'details']).'"', false)
            ->assertDontSee('action="'.route('medixa.participants.sections.destroy', [$participant, 'allergies']).'"', false);

        $viewer = $this->userWithLevel($participant, 2);
        $this->actingAs($viewer)->delete(route('medixa.participants.sections.destroy', [$participant, 'details']))->assertForbidden();

        $this->actingAs($owner)->delete(route('medixa.participants.sections.destroy', [$participant, 'details']))
            ->assertRedirect(route('medixa.participants.show', $participant));
        $this->assertNull($participant->section('details')->data);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'edit_section', 'section_key' => 'details', 'detail' => 'Cleared']);
    }

    public function test_settings_reset_to_template_defaults(): void
    {
        $participant = $this->participantFor();
        $owner = $participant->owner;

        $this->actingAs($owner)->put(route('medixa.participants.settings.update', $participant), [
            'rows' => ['allergies' => 1], 'ticks' => ['allergies' => ['show' => 1, 'public' => 1]],
        ])->assertRedirect();
        $this->assertSame(['public' => true, 'family' => false, 'carer' => false, 'doctor' => false], $participant->section('allergies')->visibility);

        $this->actingAs($owner)->put(route('medixa.participants.settings.update', $participant), [
            'rows' => ['allergies' => 1], 'reset' => ['allergies' => 1],
        ])->assertRedirect();
        $this->assertNull($participant->section('allergies')->visibility);
    }

    public function test_template_order_and_ticks_apply(): void
    {
        TemplateSection::query()->create(['section_key' => 'red_alerts', 'sort' => 1, 'visibility' => ['public' => true]]);
        $participant = $this->participantFor();
        $participant->section('red_alerts')->update(['data' => ['items' => [['alert' => 'Wanders off']]]]);

        $this->assertSame('red_alerts', \App\Services\Medixa\SectionPermissions::sectionKeys()[0]);
        $this->get('/m/'.$participant->scan_token)->assertOk()->assertSee('Wanders off');
    }
}
