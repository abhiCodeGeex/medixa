<?php

namespace Tests\Feature\Mavira\Dashboard;

use App\Events\Mavira\CareNoteAdded;
use App\Models\Mavira\AccessLog;
use App\Models\Mavira\CareNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Mavira\MaviraTestHelpers;
use Tests\TestCase;

class CareNotesTest extends TestCase
{
    use MaviraTestHelpers, RefreshDatabase;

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
        $this->assertStringNotContainsString('Fell in garden', (string) DB::table('mavira_care_notes')->value('body'));
        $this->assertTrue(AccessLog::query()->where('action', 'care_note_added')->where('patient_id', $patient->id)->exists());
        Event::assertDispatched(CareNoteAdded::class, fn (CareNoteAdded $e) => $e->note->is($note));
    }

    public function test_level_two_cannot_edit_or_delete_notes(): void
    {
        $patient = $this->patientFor();
        $note = CareNote::query()->create(['patient_id' => $patient->id, 'user_id' => $patient->owner_user_id, 'category' => 'general', 'body' => 'Original']);
        $worker = $this->userWithLevel($patient, 2); // care_notes default: view + create

        $this->actingAs($worker)->get(route('mavira.patients.notes.index', $patient))->assertOk()
            ->assertDontSee('Edit note')->assertDontSee('Delete note');
        $this->actingAs($worker)->get(route('mavira.patients.notes.edit', [$patient, $note]))->assertForbidden();
        $this->actingAs($worker)->put(route('mavira.patients.notes.update', [$patient, $note]), ['category' => 'general', 'body' => 'Hacked'])->assertForbidden();
        $this->actingAs($worker)->delete(route('mavira.patients.notes.destroy', [$patient, $note]))->assertForbidden();
        $this->assertSame('Original', $note->fresh()->body);
    }

    public function test_author_edits_and_owner_deletes_notes(): void
    {
        $patient = $this->patientFor();
        $nurse = $this->userWithLevel($patient, 3);
        $note = CareNote::query()->create(['patient_id' => $patient->id, 'user_id' => $nurse->id, 'category' => 'general', 'body' => 'Original']);
        $ownersNote = CareNote::query()->create(['patient_id' => $patient->id, 'user_id' => $patient->owner_user_id, 'category' => 'general', 'body' => 'By owner']);

        $this->actingAs($nurse)->get(route('mavira.patients.notes.index', $patient))->assertOk()->assertSee('Edit note');
        $this->actingAs($nurse)->get(route('mavira.patients.notes.edit', [$patient, $ownersNote]))->assertForbidden();
        $this->actingAs($nurse)->get(route('mavira.patients.notes.edit', [$patient, $note]))->assertOk()->assertSee('Original');
        $this->actingAs($nurse)->put(route('mavira.patients.notes.update', [$patient, $note]), ['category' => 'health', 'body' => 'Corrected'])
            ->assertRedirect(route('mavira.patients.notes.index', $patient));
        $this->assertSame('Corrected', $note->fresh()->body);
        $this->assertSame('health', $note->fresh()->category);
        $this->assertDatabaseHas('mavira_access_logs', ['action' => 'care_note_updated', 'user_id' => $nurse->id]);
        $this->actingAs($nurse)->delete(route('mavira.patients.notes.destroy', [$patient, $ownersNote]))->assertForbidden();

        // A note of another patient is not reachable through this patient.
        $other = $this->patientFor($patient->owner);
        $this->actingAs($patient->owner)->delete(route('mavira.patients.notes.destroy', [$other, $note]))->assertNotFound();

        $this->actingAs($patient->owner)->get(route('mavira.patients.notes.index', $patient))->assertSee('Delete note');
        $this->actingAs($patient->owner)->delete(route('mavira.patients.notes.destroy', [$patient, $note]))
            ->assertRedirect(route('mavira.patients.notes.index', $patient));
        $this->assertNull($note->fresh());
        $this->assertDatabaseHas('mavira_access_logs', ['action' => 'care_note_deleted', 'patient_id' => $patient->id]);
    }

    public function test_popup_add_edit_delete_return_to_the_profile_card_or_the_list(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $profile = route('mavira.patients.show', $patient);
        $list = route('mavira.patients.notes.index', $patient);

        // From the profile: back to the card the note belongs to.
        $this->actingAs($owner)->post($list, ['modal' => 1, 'return_to' => $profile, 'category' => 'incident', 'body' => 'Fell over'])
            ->assertRedirect($profile.'#incidents')->assertSessionHas('status', 'Incident reported.');
        $note = CareNote::query()->latest('id')->firstOrFail();
        $this->put(route('mavira.patients.notes.update', [$patient, $note]), ['modal' => 1, 'return_to' => $profile, 'category' => 'general', 'body' => 'Tripped'])
            ->assertRedirect($profile.'#care-notes')->assertSessionHas('status', 'Care note updated.');
        $this->assertSame('Tripped', $note->fresh()->body);

        // From the list: back to the same filters and page; anything else goes to the list.
        $this->put(route('mavira.patients.notes.update', [$patient, $note]), ['modal' => 1, 'return_to' => $list.'?type=notes&page=1', 'category' => 'general', 'body' => 'Tripped again'])
            ->assertRedirect($list.'?type=notes&page=1');
        $this->delete(route('mavira.patients.notes.destroy', [$patient, $note]), ['return_to' => 'https://example.com/'])
            ->assertRedirect($list);
        $this->assertNull($note->fresh());

        // A failed save opens the pop-up again with the error, the typed text and the category.
        $this->post($list, ['modal' => 1, 'return_to' => $profile, 'category' => 'incident', 'body' => ''])
            ->assertRedirect($profile.'#incidents')->assertSessionHasErrorsIn('note', ['body'])->assertSessionHas('note_modal', 'new');
        $this->post($list, ['modal' => 1, 'return_to' => $profile, 'category' => 'incident', 'body' => '']);
        $this->get($profile)->assertOk()->assertSee('data-open-on-load', false)
            ->assertSee('The note field is required.')->assertSee('New incident report');
        $this->assertSame(0, CareNote::query()->count());
    }

    public function test_deletes_ask_in_the_styled_popup_not_the_browser_confirm_box(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $carer = $this->userOf($owner, 'carer', false, [$patient]);
        CareNote::query()->create(['patient_id' => $patient->id, 'user_id' => $carer->id, 'category' => 'general', 'body' => 'A note']);

        foreach ([route('mavira.patients.show', $patient), route('mavira.patients.notes.index', $patient), route('mavira.users.index'), route('mavira.patients.edit', $patient)] as $url) {
            $this->actingAs($owner)->get($url)->assertOk()
                ->assertSee('id="mx-confirm"', false)
                ->assertDontSee('return confirm(', false);
        }

        // Every Mavira Health view uses data-confirm; none calls the browser's confirm() box.
        foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views/mavira')) as $file) {
            $this->assertStringNotContainsString('return confirm(', $file->getContents(), $file->getPathname());
        }
    }

    public function test_owner_profile_cards_have_popup_add_and_edit_delete_on_every_note(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $carer = $this->userOf($owner, 'carer', false, [$patient]);
        $byCarer = CareNote::query()->create(['patient_id' => $patient->id, 'user_id' => $carer->id, 'category' => 'general', 'body' => 'By carer']);
        $incident = CareNote::query()->create(['patient_id' => $patient->id, 'user_id' => $owner->id, 'category' => 'incident', 'body' => 'By owner']);

        // The owner's profile (the only page with these cards) can change any note of their patient.
        $this->actingAs($owner)->get(route('mavira.patients.show', $patient))->assertOk()
            ->assertSee('data-entry-add="note"', false)->assertSee('New incident report')
            ->assertSee(route('mavira.patients.notes.update', [$patient, $byCarer]), false)
            ->assertSee(route('mavira.patients.notes.destroy', [$patient, $incident]), false);

        // Users don't get this page.
        $this->actingAs($carer)->get(route('mavira.patients.full', $patient))->assertForbidden();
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
