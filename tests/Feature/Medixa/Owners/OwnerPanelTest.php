<?php

namespace Tests\Feature\Medixa\Owners;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** The owner panel (client design): header, blue menu, Patient Search bar; users keep the old layout. */
class OwnerPanelTest extends TestCase
{
    use MedixaTestHelpers;
    use RefreshDatabase;

    public function test_owners_get_the_owner_panel_and_users_the_care_layout(): void
    {
        $owner = $this->owner(['name' => 'Sarah Owner']);
        $patient = $this->patientFor($owner);
        $user = $this->userOf($owner, 'carer', false, [$patient]);

        $this->actingAs($owner)->get('/care')->assertOk()
            ->assertSee('class="mxo"', false)
            ->assertSee('Patient Search')->assertSee('NDIS Disability Support')
            ->assertSee('Access &amp; Permissions', false)
            ->assertSee('href="'.route('medixa.users.index').'"', false)
            ->assertSee('action="'.route('medixa.patients.index').'"', false)
            ->assertSee(now()->format('j F Y'));

        $this->actingAs($user)->get('/care')->assertOk()
            ->assertSee('class="mx-body"', false)
            ->assertDontSee('Patient Search');
    }

    public function test_patient_search_finds_a_patient_id_or_number(): void
    {
        $owner = $this->owner();
        $alex = $this->patientFor($owner, ['first_name' => 'Alex', 'last_name' => 'Smith']);
        $this->patientFor($owner, ['first_name' => 'Jane', 'last_name' => 'Brown']);
        $id = 'MX-'.str_pad((string) $alex->id, 5, '0', STR_PAD_LEFT);

        foreach ([$id, strtolower($id), (string) $alex->id] as $q) {
            $this->actingAs($owner)->get('/care/patients?q='.urlencode($q))->assertOk()
                ->assertSee('Alex Smith')->assertDontSee('Jane Brown');
        }
        $this->actingAs($owner)->get('/care/patients?q=jane')->assertSee('Jane Brown')->assertDontSee('Alex Smith');
    }

    public function test_new_incident_link_preselects_the_incident_category(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);

        $this->actingAs($owner)->get("/care/patients/{$patient->id}")->assertOk()
            ->assertSee(route('medixa.patients.notes.index', $patient).'?category=incident#add', false);

        $this->actingAs($owner)->get(route('medixa.patients.notes.index', [$patient, 'category' => 'incident']))->assertOk()
            ->assertSee('<option value="incident" selected', false);
    }
}
