<?php

namespace Tests\Feature\Medixa\Patients;

use App\Models\Medixa\CareNote;
use App\Models\Medixa\Participant;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** Patient list alert chips, patient page filter / read-only access panel, and the owner's full profile view. */
class PatientPagesTest extends TestCase
{
    use MedixaTestHelpers;
    use RefreshDatabase;

    private function withAlerts(Participant $patient): Participant
    {
        $patient->section('red_alerts')->update(['data' => ['items' => [
            ['alert' => 'Seizure risk', 'what_to_do' => 'Call 000'],
            ['alert' => 'Absconds', 'what_to_do' => 'Lock doors'],
        ]]]);
        $patient->section('high_risk')->update(['data' => ['blood_type' => 'O+', 'items' => [
            ['condition' => 'Epilepsy', 'risk_plan' => 'Midazolam'],
            ['condition' => 'Asthma'],
            ['condition' => 'Diabetes'],
        ]]]);

        return $patient;
    }

    public function test_list_shows_alert_chips_and_no_role_text(): void
    {
        $owner = $this->owner();
        $patient = $this->withAlerts($this->participantFor($owner, ['first_name' => 'Alex', 'last_name' => 'Smith']));
        $carer = $this->userOf($owner, 'carer', true, [$patient]);

        $this->actingAs($owner)->get('/care/patients')->assertOk()
            ->assertSee('Seizure risk')->assertSee('Absconds')->assertSee('Epilepsy')
            ->assertSee('mx-alert-chip-red', false)->assertSee('mx-alert-chip-orange', false)
            ->assertSee('+2 more')->assertDontSee('Diabetes')->assertDontSee('Your role');

        $this->actingAs($carer)->get('/care/patients')->assertOk()
            ->assertSee('Seizure risk')->assertDontSee('Your role')->assertDontSee('Edit Profile');
    }

    public function test_list_hides_chips_of_sections_the_user_may_not_see(): void
    {
        $owner = $this->owner();
        $patient = $this->withAlerts($this->participantFor($owner));
        $patient->section('red_alerts')->update(['visibility' => ['family' => false]]);
        $family = $this->userOf($owner, 'family', false, [$patient]);

        $this->actingAs($family)->get('/care/patients')->assertOk()
            ->assertDontSee('Seizure risk')->assertSee('Epilepsy');
    }

    public function test_list_does_not_query_per_patient(): void
    {
        $owner = $this->owner();
        $patients = [];
        for ($i = 0; $i < 6; $i++) {
            $patients[] = $this->withAlerts($this->participantFor($owner));
        }
        $carer = $this->userOf($owner, 'carer', false, $patients);

        $this->actingAs($carer)->get('/care/patients')->assertOk(); // warm caches

        \DB::enableQueryLog();
        $this->actingAs($carer)->get('/care/patients')->assertOk()->assertSee('Seizure risk');
        $count = count(\DB::getQueryLog());

        $this->assign($carer, $this->withAlerts($this->participantFor($owner)));
        \DB::flushQueryLog();
        $this->actingAs($carer)->get('/care/patients')->assertOk();
        $this->assertSame($count, count(\DB::getQueryLog()));
    }

    public function test_patient_page_has_filter_and_no_role_text(): void
    {
        $owner = $this->owner();
        $patient = $this->withAlerts($this->participantFor($owner));

        $this->actingAs($owner)->get("/care/patients/{$patient->id}")->assertOk()
            ->assertDontSee('Your role:')
            ->assertSee('data-section-filter', false)
            ->assertSee('data-filter="all"', false)->assertSee('aria-pressed="true"', false)
            ->assertSee('data-filter="red_alerts"', false)->assertSee('Red Alerts (2)')
            ->assertSee('data-section="medications"', false)
            ->assertSee('Full profile view')->assertSee(route('medixa.participants.full', $patient));
    }

    public function test_users_see_read_only_access_panel(): void
    {
        $owner = $this->owner(['name' => 'Olive Owner']);
        $patient = $this->participantFor($owner);
        $carer = $this->userOf($owner, 'carer', false, [$patient], ['name' => 'Casey Carer', 'email' => 'casey@example.com']);
        $this->userOf($owner, 'doctor', true, [$patient], ['name' => 'Dana Doctor', 'email' => 'dana@example.com']);

        $response = $this->actingAs($carer)->get("/care/patients/{$patient->id}")->assertOk()
            ->assertSee('Access &amp; Permissions', false)->assertSee('data-access-readonly', false)
            ->assertSeeInOrder(['Olive Owner', 'Owner', 'Casey Carer', 'Dana Doctor'])
            ->assertSee('dana@example.com')->assertSee('Doctor')
            ->assertDontSee('+ Add Authorised User')->assertDontSee('Full profile view')
            ->assertDontSee(route('medixa.participants.access.destroy', [$patient, $carer->id]));
        $this->assertStringNotContainsString('name="role"', $response->getContent());

        // The owner keeps the editable panel.
        $this->actingAs($owner)->get("/care/patients/{$patient->id}")->assertOk()
            ->assertSee('+ Add Authorised User')->assertDontSee('data-access-readonly', false);
    }

    public function test_owner_sees_full_profile_view(): void
    {
        $owner = $this->owner();
        $patient = $this->withAlerts($this->participantFor($owner, ['first_name' => 'Alex', 'date_of_birth' => now()->subYears(30)->subDay()]));
        $patient->section('details')->update(['data' => ['address' => '1 Test St, Sydney']]);
        $patient->section('diagnosis')->update(['visibility' => ['show' => false]]);
        CareNote::query()->create(['participant_id' => $patient->id, 'user_id' => $owner->id, 'category' => 'general', 'body' => 'Had a good day']);
        $user = $this->userOf($owner, 'carer', false, [$patient], ['name' => 'Casey Carer']);

        $response = $this->actingAs($owner)->get("/care/patients/{$patient->id}/full")->assertOk()
            ->assertSee('Full profile view')->assertSee('(age 30)')->assertSee('1 Test St, Sydney')
            ->assertSee('Red Alerts')->assertSee('Seizure risk')->assertSee('High Risk Health Conditions')->assertSee('Epilepsy')
            ->assertSee('Blood type')
            ->assertSee($patient->qrLink())->assertSee(route('medixa.devices.qr', $patient), false)
            ->assertSee('Edit profile')->assertSee('Section settings')->assertSee('Copy patient link')
            ->assertSee('Print ID card')->assertSee('Care notes')->assertSee('Expand all')->assertSee('Collapse all')
            ->assertSee('Had a good day')->assertSee('Add note')
            ->assertSee('+ Add Authorised User')->assertSee('Casey Carer')
            ->assertSee('Documents')
            ->assertSee(route('medixa.participants.settings.update', $patient))
            ->assertSee('name="rows[medications]"', false)
            ->assertSee('name="ticks[medications][show]"', false)
            ->assertSee('name="ticks[medications][doctor]"', false)
            ->assertSee(route('medixa.participants.sections.edit', [$patient, 'medications']));

        // Every section is listed, the hidden one included.
        foreach (SectionPermissions::sectionKeys() as $key) {
            $response->assertSee('data-srow="'.$key.'"', false);
        }
        $this->assertMatchesRegularExpression('/name="ticks\[diagnosis\]\[show\]" value="1"\s+aria-label/', $response->getContent());
    }

    public function test_inline_toggle_uses_the_section_settings_request(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);

        // What the full view's row form posts: only that row, unticked boxes = off.
        $this->actingAs($owner)->put("/care/patients/{$patient->id}/settings", [
            'rows' => ['medications' => '1'],
            'ticks' => ['medications' => ['show' => '1', 'public' => '1', 'doctor' => '1']],
        ])->assertRedirect();

        $perms = app(SectionPermissions::class);
        $ticks = $perms->visibilityFor($patient->fresh(), 'medications');
        $this->assertTrue($ticks['show']);
        $this->assertTrue($ticks['public']);
        $this->assertFalse($ticks['family']);
        $this->assertFalse($ticks['carer']);
        $this->assertTrue($ticks['doctor']);
        // Other rows untouched.
        $this->assertTrue($perms->visibilityFor($patient->fresh(), 'allergies')['family']);

        $this->actingAs($owner)->get("/care/patients/{$patient->id}/full")->assertOk()
            ->assertSee('name="ticks[medications][public]" value="1" checked', false);
    }

    public function test_users_and_other_owners_get_403_on_full_view(): void
    {
        $owner = $this->owner();
        $patient = $this->participantFor($owner);
        $doctor = $this->userOf($owner, 'doctor', true, [$patient]);

        $this->actingAs($doctor)->get("/care/patients/{$patient->id}/full")->assertForbidden();
        $this->actingAs($this->owner())->get("/care/patients/{$patient->id}/full")->assertForbidden();
    }
}
