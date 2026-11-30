<?php

namespace Tests\Feature\Medixa\Participants;

use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class ParticipantsTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_create_flow_gives_owner_manage_level(): void
    {
        $user = $this->careUser();

        $this->actingAs($user)->get(route('medixa.participants.create'))->assertOk();

        $response = $this->actingAs($user)->post(route('medixa.participants.store'), [
            'first_name' => 'Jane',
            'last_name' => 'Citizen',
            'date_of_birth' => '1990-04-01',
            'status' => 'active',
            'id_type' => 'qr_nfc',
        ]);

        $participant = Participant::query()->firstOrFail();
        $response->assertRedirect(route('medixa.participants.show', $participant));
        $this->assertSame($user->id, $participant->owner_user_id);
        $this->assertSame(4, ParticipantAccess::query()->where('participant_id', $participant->id)->where('user_id', $user->id)->value('level'));
        $this->assertTrue(AccessLog::query()->where('action', 'participant_created')->exists());
    }

    public function test_create_validates(): void
    {
        $this->actingAs($this->careUser())
            ->post(route('medixa.participants.store'), ['first_name' => '', 'status' => 'bogus'])
            ->assertSessionHasErrors(['first_name', 'last_name', 'status', 'id_type']);
    }

    public function test_index_lists_only_accessible_participants_and_searches(): void
    {
        $user = $this->careUser();
        $this->participantFor($user, ['first_name' => 'Alice', 'last_name' => 'Smith']);
        $shared = $this->participantFor(null, ['first_name' => 'Bob', 'last_name' => 'Jones']);
        $this->grant($user, $shared, 2);
        $this->participantFor(null, ['first_name' => 'Carol', 'last_name' => 'Hidden']);

        $this->actingAs($user)->get(route('medixa.participants.index'))
            ->assertOk()
            ->assertSee('Alice Smith')
            ->assertSee('Bob Jones')
            ->assertDontSee('Carol Hidden')
            ->assertSee('Support worker')
            ->assertSee('Never')
            ->assertSee('View profile');

        $this->actingAs($user)->get(route('medixa.participants.index', ['q' => 'ali smi']))
            ->assertOk()
            ->assertSee('Alice Smith')
            ->assertDontSee('Bob Jones');
    }

    public function test_outsider_gets_403_on_show(): void
    {
        $participant = $this->participantFor();

        $this->actingAs($this->careUser())->get(route('medixa.participants.show', $participant))->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get(route('medixa.participants.show', $participant))->assertRedirect();
    }

    public function test_show_logs_view_and_respects_via(): void
    {
        $participant = $this->participantFor();

        $this->actingAs($participant->owner)
            ->get(route('medixa.participants.show', [$participant, 'via' => 'qr']))
            ->assertOk()
            ->assertSee('Section settings')
            ->assertSee('Edit details');

        $this->assertDatabaseHas('medixa_access_logs', ['participant_id' => $participant->id, 'action' => 'view', 'method' => 'qr']);
        $this->assertNotNull($participant->fresh()->last_accessed_at);
    }

    public function test_show_hides_sections_by_level(): void
    {
        $participant = $this->participantFor();
        $participant->section('medical')->update(['permissions' => [1 => 'none'], 'data' => ['conditions' => 'Epilepsy']]);
        $participant->section('allergies')->update(['data' => ['allergies' => 'Peanuts', 'adrenaline_autoinjector' => true]]);
        $family = $this->userWithLevel($participant, 1);

        $this->actingAs($family)->get(route('medixa.participants.show', $participant))
            ->assertOk()
            ->assertSee('Peanuts')
            ->assertSee('Yes')
            ->assertDontSee('Epilepsy')
            ->assertDontSee('Medical conditions')
            ->assertDontSee('Section settings');

        $this->actingAs($family)->get(route('medixa.participants.sections.edit', [$participant, 'medical']))->assertForbidden();
        $this->actingAs($family)->get(route('medixa.participants.sections.edit', [$participant, 'allergies']))->assertForbidden();
    }

    public function test_unknown_or_record_section_is_404(): void
    {
        $participant = $this->participantFor();

        $this->actingAs($participant->owner)->get(route('medixa.participants.sections.edit', [$participant, 'nope']))->assertNotFound();
        $this->actingAs($participant->owner)->get(route('medixa.participants.sections.edit', [$participant, 'care_notes']))->assertNotFound();
    }

    public function test_level_2_cannot_edit_allergies_level_3_can_and_data_is_encrypted(): void
    {
        $participant = $this->participantFor();
        $worker = $this->userWithLevel($participant, 2);
        $nurse = $this->userWithLevel($participant, 3);
        $payload = ['allergies' => 'Penicillin', 'severity' => 'Anaphylaxis', 'reaction' => 'Use EpiPen', 'adrenaline_autoinjector' => '1'];

        $this->actingAs($worker)->get(route('medixa.participants.sections.edit', [$participant, 'allergies']))->assertForbidden();
        $this->actingAs($worker)->put(route('medixa.participants.sections.update', [$participant, 'allergies']), $payload)->assertForbidden();

        $this->actingAs($nurse)->get(route('medixa.participants.sections.edit', [$participant, 'allergies']))->assertOk()->assertSee('Most severe reaction');
        $this->actingAs($nurse)->put(route('medixa.participants.sections.update', [$participant, 'allergies']), $payload)
            ->assertRedirect(route('medixa.participants.show', $participant));

        $section = $participant->section('allergies');
        $this->assertSame('Penicillin', $section->data['allergies']);
        $this->assertTrue($section->data['adrenaline_autoinjector']);
        $this->assertSame($nurse->id, $section->updated_by);

        $raw = DB::table('medixa_participant_sections')->where('id', $section->id)->value('data');
        $this->assertStringNotContainsString('Penicillin', (string) $raw);
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'edit_section', 'section_key' => 'allergies', 'user_id' => $nurse->id]);
    }

    public function test_section_validation_honours_required_and_options(): void
    {
        $participant = $this->participantFor();

        $this->actingAs($participant->owner)
            ->put(route('medixa.participants.sections.update', [$participant, 'emergency']), ['contact_name' => '', 'blood_type' => 'Z+'])
            ->assertSessionHasErrors(['contact_name', 'contact_phone', 'blood_type']);
    }

    public function test_hidden_section_invisible_to_level_3_but_visible_to_manager(): void
    {
        $participant = $this->participantFor();
        $participant->section('medications')->update(['is_visible' => false, 'data' => ['current' => 'Keppra 500mg']]);
        $nurse = $this->userWithLevel($participant, 3);

        $this->actingAs($nurse)->get(route('medixa.participants.show', $participant))
            ->assertOk()->assertDontSee('Keppra 500mg');
        $this->actingAs($nurse)->get(route('medixa.participants.sections.edit', [$participant, 'medications']))->assertForbidden();

        $this->actingAs($participant->owner)->get(route('medixa.participants.show', $participant))
            ->assertOk()->assertSee('Keppra 500mg')->assertSee('Hidden');
    }

    public function test_settings_forbidden_for_non_manager(): void
    {
        $participant = $this->participantFor();
        $nurse = $this->userWithLevel($participant, 3);

        $this->actingAs($nurse)->get(route('medixa.participants.settings', $participant))->assertForbidden();
        $this->actingAs($nurse)->put(route('medixa.participants.settings.update', $participant), [])->assertForbidden();
        $this->actingAs($nurse)->post(route('medixa.participants.sections.toggle', [$participant, 'allergies']))->assertForbidden();
        $this->actingAs($nurse)->get(route('medixa.participants.edit', $participant))->assertForbidden();
    }

    public function test_settings_saves_matrix_and_toggle(): void
    {
        $participant = $this->participantFor();
        $owner = $participant->owner;

        $this->actingAs($owner)->get(route('medixa.participants.settings', $participant))->assertOk()->assertSee('Allergies');

        $visible = array_fill_keys(array_keys(config('medixa.sections')), '1');
        unset($visible['ndis']);

        $this->actingAs($owner)->put(route('medixa.participants.settings.update', $participant), [
            'visible' => $visible,
            'permissions' => ['allergies' => [1 => 'none', 2 => 'edit', 3 => 'edit', 4 => 'edit']],
        ])->assertRedirect(route('medixa.participants.settings', $participant));

        $allergies = $participant->section('allergies');
        $this->assertSame(['1' => 'none', '2' => 'edit'], $allergies->permissions);
        $this->assertFalse($participant->section('ndis')->is_visible);
        $this->assertTrue($participant->section('medical')->is_visible);
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'permissions_changed', 'section_key' => 'allergies']);
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'toggle_section', 'section_key' => 'ndis']);

        $worker = $this->userWithLevel($participant, 2);
        $this->actingAs($worker)->get(route('medixa.participants.sections.edit', [$participant, 'allergies']))->assertOk();

        // Quick toggle from the show page.
        $this->actingAs($owner)->post(route('medixa.participants.sections.toggle', [$participant, 'ndis']))->assertRedirect();
        $this->assertTrue($participant->section('ndis')->is_visible);
    }

    public function test_file_upload_download_and_remove(): void
    {
        Storage::fake('local');
        $participant = $this->participantFor();
        $owner = $participant->owner;

        $this->actingAs($owner)->put(route('medixa.participants.sections.update', [$participant, 'documents']), [
            'files' => [UploadedFile::fake()->create('care-plan.pdf', 200, 'application/pdf')],
        ])->assertRedirect();

        $files = $participant->section('documents')->data['files'];
        $this->assertCount(1, $files);
        $this->assertSame('care-plan.pdf', $files[0]['name']);
        $this->assertStringStartsWith('medixa/participants/'.$participant->id.'/', $files[0]['path']);
        Storage::disk('local')->assertExists($files[0]['path']);

        $this->actingAs($owner)->get(route('medixa.participants.show', $participant))->assertSee('care-plan.pdf');
        $this->actingAs($owner)->get(route('medixa.participants.sections.download', [$participant, 'documents', 'files', 0]))->assertOk();
        $this->actingAs($this->careUser())->get(route('medixa.participants.sections.download', [$participant, 'documents', 'files', 0]))->assertForbidden();

        $this->actingAs($owner)->put(route('medixa.participants.sections.update', [$participant, 'documents']), [
            'files' => [UploadedFile::fake()->create('virus.exe', 10)],
        ])->assertSessionHasErrors('files.0');

        $this->actingAs($owner)->put(route('medixa.participants.sections.update', [$participant, 'documents']), [
            'remove_files' => [0],
        ])->assertRedirect();
        $this->assertSame([], $participant->section('documents')->data['files']);
        Storage::disk('local')->assertMissing($files[0]['path']);
    }

    public function test_manager_updates_and_archives_participant(): void
    {
        $participant = $this->participantFor();
        $owner = $participant->owner;

        $this->actingAs($owner)->put(route('medixa.participants.update', $participant), [
            'first_name' => 'Renamed', 'last_name' => 'Person', 'status' => 'needs_attention', 'id_type' => 'qr',
        ])->assertRedirect(route('medixa.participants.show', $participant));
        $this->assertSame('Renamed', $participant->fresh()->first_name);
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'participant_updated']);

        $this->actingAs($owner)->delete(route('medixa.participants.destroy', $participant))
            ->assertRedirect(route('medixa.participants.index'));
        $this->assertSoftDeleted('medixa_participants', ['id' => $participant->id]);
        $this->actingAs($owner)->get(route('medixa.participants.show', $participant))->assertNotFound();
    }
}
