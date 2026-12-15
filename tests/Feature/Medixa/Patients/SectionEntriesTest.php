<?php

namespace Tests\Feature\Medixa\Patients;

use App\Models\Medixa\Patient;
use App\Models\User;
use App\Services\Medixa\SectionEntries;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/**
 * Entries of list sections, one at a time: add / change / delete (modal forms), newest first,
 * the newest 5 on the profile with "+ N more", the full list with filters and pages, and the
 * section's own fields saved on their own.
 */
class SectionEntriesTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private function items(Patient $patient, string $key): array
    {
        return array_values((array) ($patient->fresh()->section($key)->data['items'] ?? []));
    }

    private function addCondition(User $user, Patient $patient, string $name, array $extra = [])
    {
        return $this->actingAs($user)->post(
            route('medixa.patients.sections.entries.store', [$patient, 'high_risk']),
            ['condition' => $name, 'risk_plan' => 'Plan for '.$name] + $extra,
        );
    }

    public function test_owner_adds_changes_and_deletes_one_entry_and_returns_to_the_open_section(): void
    {
        $owner = $this->owner(['name' => 'Olivia Owner']);
        $patient = $this->patientFor($owner);
        $profile = route('medixa.patients.show', $patient).'#sec-high_risk';

        $this->addCondition($owner, $patient, 'Asthma')->assertRedirect($profile)->assertSessionHas('status', 'Condition added.');
        $items = $this->items($patient, 'high_risk');
        $this->assertCount(1, $items);
        $this->assertSame('Asthma', $items[0]['condition']);
        $this->assertSame(26, strlen($items[0]['_id']));
        $this->assertNotNull(SectionEntries::date($items[0]['_created_at']));
        $this->assertSame('Olivia Owner', $items[0]['_by_name']);
        $this->assertNull($items[0]['_updated_at']);
        $id = $items[0]['_id'];

        $this->travel(5)->minutes();
        $this->actingAs($owner)->put(route('medixa.patients.sections.entries.update', [$patient, 'high_risk', $id]), ['condition' => 'Asthma', 'risk_plan' => 'Inhaler in bag'])
            ->assertRedirect($profile);
        $changed = $this->items($patient, 'high_risk')[0];
        $this->assertSame('Inhaler in bag', $changed['risk_plan']);
        $this->assertSame($id, $changed['_id']);
        $this->assertSame($items[0]['_created_at'], $changed['_created_at'], 'the added time stays');
        $this->assertNotNull($changed['_updated_at']);

        $this->actingAs($owner)->delete(route('medixa.patients.sections.entries.destroy', [$patient, 'high_risk', $id]))
            ->assertRedirect($profile)->assertSessionHas('status', 'Condition deleted.');
        $this->assertSame([], $this->items($patient, 'high_risk'));

        $this->assertDatabaseHas('medixa_access_logs', ['patient_id' => $patient->id, 'section_key' => 'high_risk', 'detail' => 'Added: Asthma']);
        $this->assertDatabaseHas('medixa_access_logs', ['patient_id' => $patient->id, 'section_key' => 'high_risk', 'detail' => 'Deleted: Asthma']);
    }

    public function test_invalid_entry_reopens_the_modal_with_errors(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $store = fn (string $key, array $data) => $this->actingAs($owner)->post(route('medixa.patients.sections.entries.store', [$patient, $key]), $data);

        $store('high_risk', ['condition' => '', 'risk_plan' => 'Only a plan'])
            ->assertRedirect(route('medixa.patients.show', $patient).'#sec-high_risk')
            ->assertSessionHasErrorsIn('entry', ['condition'])
            ->assertSessionHas('entry_modal', ['section' => 'high_risk', 'entry' => 'new']);
        $this->assertSame([], $this->items($patient, 'high_risk'));

        // The page after the failed save: that pop-up opens again with the error and the typed values.
        // (Session assertions above use up the flashed data, so this posts again.)
        $store('high_risk', ['condition' => '', 'risk_plan' => 'Only a plan']);
        $this->get(route('medixa.patients.show', $patient))->assertOk()
            ->assertSee('data-open-on-load', false)
            ->assertSee('The Condition field is required.')->assertSee('>Only a plan</textarea>', false)
            ->assertDontSee('Fill in at least one field');

        // Sections without a required field still need at least one value.
        $store('diagnosis', [])->assertSessionHasErrorsIn('entry', ['entry']);
        $store('diagnosis', []);
        $this->get(route('medixa.patients.show', $patient))->assertOk()
            ->assertSee('Fill in at least one field of the diagnosis.')->assertDontSee('The Condition field is required.');
    }

    public function test_profile_shows_the_newest_five_and_more_links_to_the_full_list(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        foreach (range(1, 7) as $i) {
            $this->addCondition($owner, $patient, 'Condition '.$i);
            $this->travel(1)->minutes();
        }

        $page = $this->actingAs($owner)->get(route('medixa.patients.show', $patient))->assertOk();
        $page->assertSeeInOrder(['Condition 7', 'Condition 6', 'Condition 5', 'Condition 4', 'Condition 3']);
        $page->assertDontSee('Plan for Condition 2');
        $page->assertSee('+ 2 more');
        $page->assertSee(route('medixa.patients.sections.entries.index', [$patient, 'high_risk']), false);
        $page->assertSee('Added '.now()->setTimezone(config('app.timezone'))->format('j M Y'), false);
    }

    public function test_full_list_pages_filters_and_returns_there_after_a_change(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        foreach (range(1, 12) as $i) {
            $this->actingAs($owner)->post(route('medixa.patients.sections.entries.store', [$patient, 'allergies']), [
                'allergen' => 'Allergen '.$i, 'severity' => $i % 2 ? 'Mild' : 'Severe',
            ]);
            $this->travel(1)->minutes();
        }
        $url = route('medixa.patients.sections.entries.index', [$patient, 'allergies']);

        $this->get($url)->assertOk()->assertSeeInOrder(['Allergen 12', 'Allergen 3'])->assertDontSee('Allergen 2<', false);
        $this->get($url.'?page=2')->assertOk()->assertSee('Allergen 2')->assertSee('Allergen 1');
        $this->get($url.'?page=9')->assertRedirect($url.'?page=2');

        $this->get($url.'?f[severity]=Severe')->assertOk()->assertSee('Allergen 12')->assertDontSee('Allergen 11');
        $this->get($url.'?q=allergen+1')->assertOk()->assertSee('Allergen 10')->assertDontSee('Allergen 9');
        $this->get($url.'?from='.now()->addDay()->toDateString())->assertOk()->assertSee('match these filters');

        // A change made on page 2 comes back to page 2.
        $id = collect($this->items($patient, 'allergies'))->firstWhere('allergen', 'Allergen 1')['_id'];
        $this->put(route('medixa.patients.sections.entries.update', [$patient, 'allergies', $id]), ['allergen' => 'Allergen 1', 'severity' => 'Moderate', 'return_to' => $url.'?page=2'])
            ->assertRedirect($url.'?page=2');
        // Anything else as return_to goes to the profile.
        $this->delete(route('medixa.patients.sections.entries.destroy', [$patient, 'allergies', $id]), ['return_to' => 'https://example.com/'])
            ->assertRedirect(route('medixa.patients.show', $patient).'#sec-allergies');
    }

    public function test_section_fields_save_on_their_own_and_keep_entries_and_documents(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $this->addCondition($owner, $patient, 'Epilepsy');
        $details = $patient->section('details');
        $details->update(['data' => ['phone' => '0400 000 000', 'documents' => [['name' => 'plan.pdf', 'path' => 'x/plan.pdf', 'size' => 1]]]]);

        $this->actingAs($owner)->put(route('medixa.patients.sections.fields.update', [$patient, 'high_risk']), ['blood_type' => 'O+', 'advance_care_directive' => '1'])
            ->assertRedirect(route('medixa.patients.show', $patient).'#sec-high_risk');
        $data = $patient->fresh()->section('high_risk')->data;
        $this->assertSame('O+', $data['blood_type']);
        $this->assertTrue($data['advance_care_directive']);
        $this->assertSame('Epilepsy', $data['items'][0]['condition']);

        $this->put(route('medixa.patients.sections.fields.update', [$patient, 'details']), ['phone' => '0411 111 111', 'gender' => 'Nope'])
            ->assertSessionHasErrorsIn('fields', ['gender'])->assertSessionHas('fields_modal', 'details');
        $this->put(route('medixa.patients.sections.fields.update', [$patient, 'details']), ['phone' => '0411 111 111']);
        $data = $patient->fresh()->section('details')->data;
        $this->assertSame('0411 111 111', $data['phone']);
        $this->assertCount(1, $data['documents'], 'documents are not touched');
    }

    public function test_users_need_edit_profile_to_change_entries_but_can_read_the_list(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $this->addCondition($owner, $patient, 'Asthma');
        $id = $this->items($patient, 'high_risk')[0]['_id'];

        $reader = $this->userOf($owner, 'carer', false, [$patient]);
        $this->actingAs($reader)->get(route('medixa.patients.sections.entries.index', [$patient, 'high_risk']))
            ->assertOk()->assertSee('Asthma')
            ->assertDontSee(route('medixa.patients.sections.entries.update', [$patient, 'high_risk', $id]), false);
        $this->addCondition($reader, $patient, 'Nope')->assertForbidden();
        $this->put(route('medixa.patients.sections.entries.update', [$patient, 'high_risk', $id]), ['condition' => 'X'])->assertForbidden();
        $this->delete(route('medixa.patients.sections.entries.destroy', [$patient, 'high_risk', $id]))->assertForbidden();

        $editor = $this->userOf($owner, 'carer', true, [$patient]);
        $this->addCondition($editor, $patient, 'Hay fever')->assertRedirect();
        $this->assertCount(2, $this->items($patient, 'high_risk'));

        $stranger = $this->owner();
        $this->actingAs($stranger)->get(route('medixa.patients.sections.entries.index', [$patient, 'high_risk']))->assertForbidden();
        $this->actingAs($owner)->get(route('medixa.patients.sections.entries.index', [$patient, 'details']))->assertNotFound();
        $this->put(route('medixa.patients.sections.entries.update', [$patient, 'high_risk', str_repeat('a', 26)]), ['condition' => 'X'])->assertNotFound();
    }

    public function test_old_data_gets_ids_and_plain_values_become_an_entry(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $patient->section('medications')->update(['data' => ['items' => [['medicine' => 'First'], ['medicine' => 'Second']]]]);
        $patient->section('diagnosis')->update(['data' => ['clinical_diagnoses' => 'Epilepsy', 'triggers' => 'Noise']]);

        $this->actingAs($owner)->get(route('medixa.patients.show', $patient))->assertOk()
            ->assertSeeInOrder(['Second', 'First']) // stored order kept: the last row is the newest
            ->assertSee('Epilepsy');

        $meds = $this->items($patient, 'medications');
        $this->assertNotEmpty($meds[0]['_id']);
        $this->assertNotSame($meds[0]['_id'], $meds[1]['_id']);
        $diagnosis = $patient->fresh()->section('diagnosis')->data;
        $this->assertArrayNotHasKey('clinical_diagnoses', $diagnosis);
        $this->assertSame('Epilepsy', $diagnosis['items'][0]['clinical_diagnoses']);
        $this->assertSame('Noise', $diagnosis['items'][0]['triggers']);

        // Ids stay the same on the next read.
        $this->get(route('medixa.patients.show', $patient));
        $this->assertSame($meds[0]['_id'], $this->items($patient, 'medications')[0]['_id']);
    }

    public function test_the_whole_section_form_keeps_entry_ids_and_added_times(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $this->addCondition($owner, $patient, 'Asthma');
        $before = $this->items($patient, 'high_risk')[0];

        $this->actingAs($owner)->put(route('medixa.patients.sections.update', [$patient, 'high_risk']), ['items' => [
            ['_id' => $before['_id'], 'condition' => 'Asthma', 'risk_plan' => 'Changed'],
            ['condition' => 'New one'],
        ]])->assertRedirect(route('medixa.patients.show', $patient).'#sec-high_risk');

        $items = $this->items($patient, 'high_risk');
        $this->assertSame($before['_id'], $items[0]['_id']);
        $this->assertSame($before['_created_at'], $items[0]['_created_at']);
        $this->assertNotNull($items[0]['_updated_at']);
        $this->assertSame('New one', $items[1]['condition']);
        $this->assertSame(26, strlen($items[1]['_id']));
    }

    public function test_side_panels_show_five_with_more_links(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        foreach (range(1, 7) as $i) {
            $patient->careNotes()->create(['user_id' => $owner->id, 'category' => 'general', 'body' => 'Note '.$i]);
            $patient->careNotes()->create(['user_id' => $owner->id, 'category' => 'incident', 'body' => 'Incident '.$i]);
        }

        $page = $this->actingAs($owner)->get(route('medixa.patients.show', $patient))->assertOk();
        $notes = route('medixa.patients.notes.index', $patient);
        $page->assertSee($notes.'?type=notes', false)->assertSee($notes.'?type=incident', false);
        $this->assertSame(2, substr_count($page->getContent(), '+ 2 more'));

        $this->get($notes.'?type=incident')->assertOk()->assertSee('Incident 7')->assertDontSee('Note 7');
        $this->get($notes.'?type=notes')->assertOk()->assertSee('Note 7')->assertDontSee('Incident 7');
        $this->get($notes.'?q=incident+3')->assertOk()->assertSee('Incident 3')->assertDontSee('Incident 4');
    }
}
