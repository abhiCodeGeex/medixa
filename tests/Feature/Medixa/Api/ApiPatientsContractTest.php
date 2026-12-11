<?php

namespace Tests\Feature\Medixa\Api;

use App\Models\Medixa\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** docs/owners-patients-spec.md section 8: API v1 contract for the mobile app. */
class ApiPatientsContractTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['medixa.two_factor_required_for' => []]);
    }

    private function patient(): Participant
    {
        $owner = $this->owner(['name' => 'Olive Owner']);
        $patient = $this->participantFor($owner, ['first_name' => 'Alex', 'last_name' => 'Smith']);
        $patient->section('red_alerts')->update(['data' => ['items' => [['alert' => 'Seizure risk', 'what_to_do' => 'Call 000']]]]);
        $patient->section('high_risk')->update(['data' => ['blood_type' => 'O+', 'items' => [['condition' => 'Epilepsy']]]]);
        $patient->section('diagnosis')->update(['visibility' => ['show' => false]]);

        return $patient;
    }

    public function test_me_for_a_user(): void
    {
        $patient = $this->patient();
        $user = $this->userOf($patient->owner, 'doctor', true, [$patient]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('user.account', 'user')
            ->assertJsonPath('user.role', 'doctor')
            ->assertJsonPath('user.role_label', 'Doctor')
            ->assertJsonPath('user.can_edit', true)
            ->assertJsonPath('patients', 1)
            ->assertJsonPath('owner.id', $patient->owner_user_id)
            ->assertJsonPath('owner.name', 'Olive Owner');
    }

    public function test_patients_list_and_alias(): void
    {
        $patient = $this->patient();
        $user = $this->userOf($patient->owner, 'carer', false, [$patient]);
        Sanctum::actingAs($user);

        $keys = ['id', 'name', 'first_name', 'last_name', 'initials', 'status', 'status_label', 'id_type', 'id_type_label', 'id_active', 'role', 'role_label', 'can_edit', 'last_accessed_at', 'photo_url'];
        $this->getJson('/api/v1/patients?q=ale')->assertOk()->assertJsonStructure(['data' => [$keys]])
            ->assertJsonPath('data.0.role', 'carer')->assertJsonPath('data.0.can_edit', false);
        $this->getJson('/api/v1/participants')->assertOk()->assertJsonPath('data.0.id', $patient->id);
    }

    public function test_detail_for_user_and_owner(): void
    {
        $patient = $this->patient();
        $user = $this->userOf($patient->owner, 'carer', false, [$patient]);

        Sanctum::actingAs($user);
        $response = $this->getJson("/api/v1/patients/{$patient->id}")->assertOk()
            ->assertJsonPath('data.is_owner', false)
            ->assertJsonPath('data.red_alerts', ['Seizure risk – Call 000'])
            ->assertJsonPath('data.high_risk', ['Epilepsy'])
            ->assertJsonStructure(['data' => ['date_of_birth', 'web_url', 'sections' => [['key', 'label', 'description', 'list', 'can_edit', 'fields', 'items', 'count']]]]);
        $keys = collect($response->json('data.sections'))->pluck('key');
        $this->assertNotContains('diagnosis', $keys);
        $this->assertContains('red_alerts', $keys);

        Sanctum::actingAs($patient->owner);
        $sections = collect($this->getJson("/api/v1/patients/{$patient->id}")->assertOk()
            ->assertJsonPath('data.is_owner', true)->assertJsonPath('data.role', 'owner')->assertJsonPath('data.can_edit', true)
            ->json('data.sections'))->keyBy('key');
        $this->assertTrue($sections['diagnosis']['hidden']);
        $this->assertFalse($sections['details']['hidden']);
        $this->assertTrue($sections['diagnosis']['can_edit']);
    }

    public function test_scan_returns_patient_and_participant_keys(): void
    {
        $patient = $this->patient();
        Sanctum::actingAs($patient->owner);

        $this->postJson('/api/v1/scan', ['url' => $patient->scanUrl()])->assertOk()
            ->assertJsonPath('patient_id', $patient->id)
            ->assertJsonPath('participant_id', $patient->id)
            ->assertJsonPath('patient.id', $patient->id)
            ->assertJsonPath('participant.id', $patient->id);
    }
}
