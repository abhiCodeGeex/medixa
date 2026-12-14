<?php

namespace Tests\Feature\Medixa\Dashboard;

use App\Events\Medixa\CareNoteAdded;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\CareNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class CareNotesTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_family_can_view_and_add(): void
    {
        $patient = $this->patientFor();
        CareNote::query()->create(['patient_id' => $patient->id, 'user_id' => $patient->owner_user_id, 'category' => 'health', 'body' => "Line one\n<b>Line two</b>"]);
        $family = $this->userWithLevel($patient, 1);

        $this->actingAs($family)->get("/care/patients/{$patient->id}/notes")->assertOk()
            ->assertSee('Line one<br />', false)
            ->assertSee('&lt;b&gt;Line two&lt;/b&gt;', false)
            ->assertSee('Health')
            ->assertSee('Save note');

        // Every assigned user adds notes (spec section 4).
        $this->actingAs($family)->post("/care/patients/{$patient->id}/notes", ['category' => 'general', 'body' => 'x'])->assertRedirect();
        $this->assertSame(2, CareNote::query()->count());
    }

    public function test_level_two_can_add_and_body_is_encrypted_and_logged(): void
    {
        Event::fake([CareNoteAdded::class]);
        $patient = $this->patientFor();
        $worker = $this->userWithLevel($patient, 2);

        $this->actingAs($worker)->get("/care/patients/{$patient->id}/notes")->assertOk()->assertSee('Save note');

        $this->actingAs($worker)->post("/care/patients/{$patient->id}/notes", ['category' => 'incident', 'body' => 'Fell in garden'])
            ->assertRedirect("/care/patients/{$patient->id}/notes");

        $note = CareNote::query()->sole();
        $this->assertSame('Fell in garden', $note->body);
        $this->assertSame($worker->id, $note->user_id);
        $this->assertStringNotContainsString('Fell in garden', (string) DB::table('medixa_care_notes')->value('body'));
        $this->assertTrue(AccessLog::query()->where('action', 'care_note_added')->where('patient_id', $patient->id)->exists());
        Event::assertDispatched(CareNoteAdded::class, fn (CareNoteAdded $e) => $e->note->is($note));
    }

    public function test_level_two_cannot_edit_or_delete_notes(): void
    {
        $patient = $this->patientFor();
        $note = CareNote::query()->create(['patient_id' => $patient->id, 'user_id' => $patient->owner_user_id, 'category' => 'general', 'body' => 'Original']);
        $worker = $this->userWithLevel($patient, 2); // care_notes default: view + create

        $this->actingAs($worker)->get(route('medixa.patients.notes.index', $patient))->assertOk()
            ->assertDontSee('Edit note')->assertDontSee('Delete note');
        $this->actingAs($worker)->get(route('medixa.patients.notes.edit', [$patient, $note]))->assertForbidden();
        $this->actingAs($worker)->put(route('medixa.patients.notes.update', [$patient, $note]), ['category' => 'general', 'body' => 'Hacked'])->assertForbidden();
        $this->actingAs($worker)->delete(route('medixa.patients.notes.destroy', [$patient, $note]))->assertForbidden();
        $this->assertSame('Original', $note->fresh()->body);
    }

    public function test_author_edits_and_owner_deletes_notes(): void
    {
        $patient = $this->patientFor();
        $nurse = $this->userWithLevel($patient, 3);
        $note = CareNote::query()->create(['patient_id' => $patient->id, 'user_id' => $nurse->id, 'category' => 'general', 'body' => 'Original']);
        $ownersNote = CareNote::query()->create(['patient_id' => $patient->id, 'user_id' => $patient->owner_user_id, 'category' => 'general', 'body' => 'By owner']);

        $this->actingAs($nurse)->get(route('medixa.patients.notes.index', $patient))->assertOk()->assertSee('Edit note');
        $this->actingAs($nurse)->get(route('medixa.patients.notes.edit', [$patient, $ownersNote]))->assertForbidden();
        $this->actingAs($nurse)->get(route('medixa.patients.notes.edit', [$patient, $note]))->assertOk()->assertSee('Original');
        $this->actingAs($nurse)->put(route('medixa.patients.notes.update', [$patient, $note]), ['category' => 'health', 'body' => 'Corrected'])
            ->assertRedirect(route('medixa.patients.notes.index', $patient));
        $this->assertSame('Corrected', $note->fresh()->body);
        $this->assertSame('health', $note->fresh()->category);
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'care_note_updated', 'user_id' => $nurse->id]);
        $this->actingAs($nurse)->delete(route('medixa.patients.notes.destroy', [$patient, $ownersNote]))->assertForbidden();

        // A note of another patient is not reachable through this patient.
        $other = $this->patientFor($patient->owner);
        $this->actingAs($patient->owner)->delete(route('medixa.patients.notes.destroy', [$other, $note]))->assertNotFound();

        $this->actingAs($patient->owner)->get(route('medixa.patients.notes.index', $patient))->assertSee('Delete note');
        $this->actingAs($patient->owner)->delete(route('medixa.patients.notes.destroy', [$patient, $note]))
            ->assertRedirect(route('medixa.patients.notes.index', $patient));
        $this->assertNull($note->fresh());
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'care_note_deleted', 'patient_id' => $patient->id]);
    }

    public function test_validation_rejects_bad_category_and_long_body(): void
    {
        $patient = $this->patientFor();
        $this->actingAs($patient->owner)->post("/care/patients/{$patient->id}/notes", ['category' => 'nope', 'body' => str_repeat('a', 5001)])
            ->assertSessionHasErrors(['category', 'body']);
    }

    public function test_outsider_gets_403(): void
    {
        $patient = $this->patientFor();
        $outsider = $this->careUser();

        $this->actingAs($outsider)->get("/care/patients/{$patient->id}/notes")->assertForbidden();
        $this->actingAs($outsider)->post("/care/patients/{$patient->id}/notes", ['category' => 'general', 'body' => 'x'])->assertForbidden();
    }

    public function test_care_notes_index_excludes_patients_without_access(): void
    {
        $owner = $this->owner();
        $visible = $this->patientFor($owner, ['first_name' => 'Vera', 'last_name' => 'Visible']);
        $user = $this->userOf($owner, 'carer', false, [$visible]);
        $blocked = $this->patientFor($owner, ['first_name' => 'Hugo', 'last_name' => 'Hidden']); // not assigned
        $stranger = $this->patientFor(null, ['first_name' => 'Sam', 'last_name' => 'Stranger']);

        foreach ([$visible, $blocked, $stranger] as $p) {
            CareNote::query()->create(['patient_id' => $p->id, 'user_id' => $p->owner_user_id, 'category' => 'general', 'body' => 'Note for '.$p->first_name]);
        }

        $this->actingAs($user)->get('/care/care-notes')->assertOk()
            ->assertSee('Note for Vera')->assertSee('Vera Visible')
            ->assertDontSee('Note for Hugo')->assertDontSee('Note for Sam');

        // Filtering by a patient without view access falls back to the allowed set.
        $this->actingAs($user)->get('/care/care-notes?patient='.$blocked->id)->assertOk()->assertDontSee('Note for Hugo');
        $this->actingAs($user)->get('/care/care-notes?patient='.$visible->id)->assertOk()->assertSee('Note for Vera');
    }
}
