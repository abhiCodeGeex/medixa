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
        $participant = $this->participantFor();
        CareNote::query()->create(['participant_id' => $participant->id, 'user_id' => $participant->owner_user_id, 'category' => 'health', 'body' => "Line one\n<b>Line two</b>"]);
        $family = $this->userWithLevel($participant, 1);

        $this->actingAs($family)->get("/care/patients/{$participant->id}/notes")->assertOk()
            ->assertSee('Line one<br />', false)
            ->assertSee('&lt;b&gt;Line two&lt;/b&gt;', false)
            ->assertSee('Health')
            ->assertSee('Save note');

        // Every assigned user adds notes (spec section 4).
        $this->actingAs($family)->post("/care/patients/{$participant->id}/notes", ['category' => 'general', 'body' => 'x'])->assertRedirect();
        $this->assertSame(2, CareNote::query()->count());
    }

    public function test_level_two_can_add_and_body_is_encrypted_and_logged(): void
    {
        Event::fake([CareNoteAdded::class]);
        $participant = $this->participantFor();
        $worker = $this->userWithLevel($participant, 2);

        $this->actingAs($worker)->get("/care/patients/{$participant->id}/notes")->assertOk()->assertSee('Save note');

        $this->actingAs($worker)->post("/care/patients/{$participant->id}/notes", ['category' => 'incident', 'body' => 'Fell in garden'])
            ->assertRedirect("/care/patients/{$participant->id}/notes");

        $note = CareNote::query()->sole();
        $this->assertSame('Fell in garden', $note->body);
        $this->assertSame($worker->id, $note->user_id);
        $this->assertStringNotContainsString('Fell in garden', (string) DB::table('medixa_care_notes')->value('body'));
        $this->assertTrue(AccessLog::query()->where('action', 'care_note_added')->where('participant_id', $participant->id)->exists());
        Event::assertDispatched(CareNoteAdded::class, fn (CareNoteAdded $e) => $e->note->is($note));
    }

    public function test_level_two_cannot_edit_or_delete_notes(): void
    {
        $participant = $this->participantFor();
        $note = CareNote::query()->create(['participant_id' => $participant->id, 'user_id' => $participant->owner_user_id, 'category' => 'general', 'body' => 'Original']);
        $worker = $this->userWithLevel($participant, 2); // care_notes default: view + create

        $this->actingAs($worker)->get(route('medixa.participants.notes.index', $participant))->assertOk()
            ->assertDontSee('Edit note')->assertDontSee('Delete note');
        $this->actingAs($worker)->get(route('medixa.participants.notes.edit', [$participant, $note]))->assertForbidden();
        $this->actingAs($worker)->put(route('medixa.participants.notes.update', [$participant, $note]), ['category' => 'general', 'body' => 'Hacked'])->assertForbidden();
        $this->actingAs($worker)->delete(route('medixa.participants.notes.destroy', [$participant, $note]))->assertForbidden();
        $this->assertSame('Original', $note->fresh()->body);
    }

    public function test_author_edits_and_owner_deletes_notes(): void
    {
        $participant = $this->participantFor();
        $nurse = $this->userWithLevel($participant, 3);
        $note = CareNote::query()->create(['participant_id' => $participant->id, 'user_id' => $nurse->id, 'category' => 'general', 'body' => 'Original']);
        $ownersNote = CareNote::query()->create(['participant_id' => $participant->id, 'user_id' => $participant->owner_user_id, 'category' => 'general', 'body' => 'By owner']);

        $this->actingAs($nurse)->get(route('medixa.participants.notes.index', $participant))->assertOk()->assertSee('Edit note');
        $this->actingAs($nurse)->get(route('medixa.participants.notes.edit', [$participant, $ownersNote]))->assertForbidden();
        $this->actingAs($nurse)->get(route('medixa.participants.notes.edit', [$participant, $note]))->assertOk()->assertSee('Original');
        $this->actingAs($nurse)->put(route('medixa.participants.notes.update', [$participant, $note]), ['category' => 'health', 'body' => 'Corrected'])
            ->assertRedirect(route('medixa.participants.notes.index', $participant));
        $this->assertSame('Corrected', $note->fresh()->body);
        $this->assertSame('health', $note->fresh()->category);
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'care_note_updated', 'user_id' => $nurse->id]);
        $this->actingAs($nurse)->delete(route('medixa.participants.notes.destroy', [$participant, $ownersNote]))->assertForbidden();

        // A note of another participant is not reachable through this participant.
        $other = $this->participantFor($participant->owner);
        $this->actingAs($participant->owner)->delete(route('medixa.participants.notes.destroy', [$other, $note]))->assertNotFound();

        $this->actingAs($participant->owner)->get(route('medixa.participants.notes.index', $participant))->assertSee('Delete note');
        $this->actingAs($participant->owner)->delete(route('medixa.participants.notes.destroy', [$participant, $note]))
            ->assertRedirect(route('medixa.participants.notes.index', $participant));
        $this->assertNull($note->fresh());
        $this->assertDatabaseHas('medixa_access_logs', ['action' => 'care_note_deleted', 'participant_id' => $participant->id]);
    }

    public function test_validation_rejects_bad_category_and_long_body(): void
    {
        $participant = $this->participantFor();
        $this->actingAs($participant->owner)->post("/care/patients/{$participant->id}/notes", ['category' => 'nope', 'body' => str_repeat('a', 5001)])
            ->assertSessionHasErrors(['category', 'body']);
    }

    public function test_outsider_gets_403(): void
    {
        $participant = $this->participantFor();
        $outsider = $this->careUser();

        $this->actingAs($outsider)->get("/care/patients/{$participant->id}/notes")->assertForbidden();
        $this->actingAs($outsider)->post("/care/patients/{$participant->id}/notes", ['category' => 'general', 'body' => 'x'])->assertForbidden();
    }

    public function test_care_notes_index_excludes_patients_without_access(): void
    {
        $owner = $this->owner();
        $visible = $this->participantFor($owner, ['first_name' => 'Vera', 'last_name' => 'Visible']);
        $user = $this->userOf($owner, 'carer', false, [$visible]);
        $blocked = $this->participantFor($owner, ['first_name' => 'Hugo', 'last_name' => 'Hidden']); // not assigned
        $stranger = $this->participantFor(null, ['first_name' => 'Sam', 'last_name' => 'Stranger']);

        foreach ([$visible, $blocked, $stranger] as $p) {
            CareNote::query()->create(['participant_id' => $p->id, 'user_id' => $p->owner_user_id, 'category' => 'general', 'body' => 'Note for '.$p->first_name]);
        }

        $this->actingAs($user)->get('/care/care-notes')->assertOk()
            ->assertSee('Note for Vera')->assertSee('Vera Visible')
            ->assertDontSee('Note for Hugo')->assertDontSee('Note for Sam');

        // Filtering by a participant without view access falls back to the allowed set.
        $this->actingAs($user)->get('/care/care-notes?participant='.$blocked->id)->assertOk()->assertDontSee('Note for Hugo');
        $this->actingAs($user)->get('/care/care-notes?participant='.$visible->id)->assertOk()->assertSee('Note for Vera');
    }
}
