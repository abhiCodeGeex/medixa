<?php

namespace Tests\Feature\Medixa\Api;

use App\Events\Medixa\CareNoteAdded;
use App\Events\Medixa\PatientScanned;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Patient;
use App\Models\User;
use App\Notifications\Medixa\PatientAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class ApiPatientsTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['medixa.two_factor_required_for' => []]);
    }

    public function test_list_shows_only_accessible_patients_and_searches(): void
    {
        $owner = $this->owner();
        $mine = $this->patientFor($owner, ['first_name' => 'Alice', 'last_name' => 'Nguyen']);
        $also = $this->patientFor($owner, ['first_name' => 'Bob', 'last_name' => 'Smith']);
        $this->patientFor($owner, ['first_name' => 'Hidden', 'last_name' => 'Person']);
        $user = $this->userOf($owner, 'carer', true, [$mine, $also]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/patients')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Alice Nguyen')
            ->assertJsonPath('data.0.role', 'carer')
            ->assertJsonPath('data.0.role_label', 'Carer')
            ->assertJsonPath('data.0.can_edit', true)
            ->assertJsonPath('data.1.role', 'carer')
            ->assertJsonMissing(['name' => 'Hidden Person']);

        $this->getJson('/api/v1/patients?q=smi')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $also->id);
    }

    public function test_detail_shows_only_viewable_sections_and_logs_view(): void
    {
        $patient = $this->patientFor();
        $patient->section('allergies')->update(['data' => ['adrenaline_autoinjector' => true, 'items' => [['allergen' => 'Peanuts', 'severity' => 'Severe']]]]);
        $patient->section('diagnosis')->update(['visibility' => ['family' => false]]);
        $family = $this->userWithLevel($patient, 1);

        Sanctum::actingAs($family);

        $response = $this->getJson("/api/v1/patients/{$patient->id}")->assertOk()
            ->assertJsonPath('data.id', $patient->id)
            ->assertJsonMissingPath('data.scan_token');

        $sections = collect($response->json('data.sections'))->keyBy('key');
        $this->assertFalse($sections->has('diagnosis'));
        $this->assertFalse($sections['allergies']['can_edit']);
        $this->assertTrue($sections['allergies']['list']);
        $this->assertSame(1, $sections['allergies']['count']);
        $this->assertSame('Known allergies and reactions', $sections['allergies']['description']);
        $item = collect($sections['allergies']['items'][0])->keyBy('name');
        $this->assertSame('Peanuts', $item['allergen']['value']);
        $fields = collect($sections['allergies']['fields'])->keyBy('name');
        $this->assertSame('Yes', $fields['adrenaline_autoinjector']['display']);
        $this->assertArrayNotHasKey('hidden', $sections['allergies']);
        $response->assertJsonPath('data.is_owner', false)->assertJsonPath('data.role', 'family');

        $this->assertTrue(AccessLog::query()->where('patient_id', $patient->id)->where('action', 'view')->where('method', 'app')->where('user_id', $family->id)->exists());
    }

    public function test_outsider_gets_403_on_detail(): void
    {
        $patient = $this->patientFor();
        Sanctum::actingAs($this->careUser());

        $this->getJson("/api/v1/patients/{$patient->id}")->assertForbidden();
        $this->getJson("/api/v1/patients/{$patient->id}/care-notes")->assertForbidden();
    }

    public function test_scan_by_url_and_token(): void
    {
        Event::fake([PatientScanned::class]);
        $patient = $this->patientFor();
        $worker = $this->userWithLevel($patient, 2);
        Sanctum::actingAs($worker);

        $this->postJson('/api/v1/scan', ['url' => $patient->scanUrl().'?t=nfc'])->assertOk()
            ->assertJsonPath('patient_id', $patient->id)
            ->assertJsonPath('source', 'nfc');

        $this->postJson('/api/v1/scan', ['token' => $patient->scan_token])->assertOk()->assertJsonPath('patient_id', $patient->id);

        $this->assertSame(2, AccessLog::query()->where('patient_id', $patient->id)->where('action', 'scan')->where('method', 'app')->count());
        Event::assertDispatched(PatientScanned::class, fn (PatientScanned $e) => $e->method === 'app' && $e->user->is($worker) && $e->patient->is($patient));
    }

    public function test_scan_by_short_link_from_a_qr_code_or_wristband(): void
    {
        Event::fake([PatientScanned::class]);
        $patient = $this->patientFor();
        $patient->forceFill(['qr_short_url' => 'https://s.test/QRCODE1', 'nfc_short_url' => 'https://s.test/NFCTAG1'])->saveQuietly();
        Sanctum::actingAs($this->userWithLevel($patient, 2));

        $this->postJson('/api/v1/scan', ['url' => 'https://s.test/QRCODE1'])->assertOk()
            ->assertJsonPath('patient_id', $patient->id)->assertJsonPath('source', 'qr');
        $this->postJson('/api/v1/scan', ['url' => 'https://s.test/NFCTAG1'])->assertOk()
            ->assertJsonPath('patient_id', $patient->id)->assertJsonPath('source', 'nfc');
        $this->postJson('/api/v1/scan', ['url' => 'https://s.test/UNKNOWN'])->assertNotFound()->assertJsonPath('error', 'unknown_id');
    }

    public function test_scan_unknown_inactive_and_no_access(): void
    {
        Event::fake([PatientScanned::class]);
        $patient = $this->patientFor();
        $inactive = $this->patientFor(null, ['id_active' => false]);
        $user = $this->userWithLevel($inactive, 2);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/scan', ['token' => 'doesnotexist123'])->assertNotFound()->assertJsonPath('error', 'unknown_id');
        $this->postJson('/api/v1/scan', ['token' => $inactive->scan_token])->assertNotFound()->assertJsonPath('error', 'id_inactive');
        $this->postJson('/api/v1/scan', ['url' => $patient->scanUrl()])->assertForbidden()->assertJsonPath('error', 'no_access');
        $this->postJson('/api/v1/scan', [])->assertStatus(422);

        Event::assertNotDispatched(PatientScanned::class);
        $this->assertSame(0, AccessLog::query()->where('action', 'scan')->count());
    }

    public function test_care_notes_view_and_create_permissions(): void
    {
        Event::fake([CareNoteAdded::class]);
        $patient = $this->patientFor();
        CareNote::query()->create(['patient_id' => $patient->id, 'user_id' => $patient->owner_user_id, 'category' => 'health', 'body' => 'Had lunch']);
        $family = $this->userWithLevel($patient, 1);
        $worker = $this->userWithLevel($patient, 2);

        Sanctum::actingAs($family);
        $this->getJson("/api/v1/patients/{$patient->id}/care-notes")->assertOk()
            ->assertJsonPath('data.0.body', 'Had lunch')
            ->assertJsonPath('data.0.patient_id', $patient->id)
            ->assertJsonPath('can_create', true);

        Sanctum::actingAs($worker);
        $this->postJson("/api/v1/patients/{$patient->id}/care-notes", ['category' => 'nope', 'body' => 'x'])->assertStatus(422);
        $this->postJson("/api/v1/patients/{$patient->id}/care-notes", ['category' => 'incident', 'body' => 'Fell over'])
            ->assertCreated()->assertJsonPath('data.body', 'Fell over')->assertJsonPath('data.author.id', $worker->id);

        $this->assertSame(2, CareNote::query()->count());
        Sanctum::actingAs($this->careUser());
        $this->postJson("/api/v1/patients/{$patient->id}/care-notes", ['category' => 'general', 'body' => 'x'])->assertForbidden();
        Event::assertDispatched(CareNoteAdded::class, fn (CareNoteAdded $e) => $e->note->body === 'Fell over');
    }

    public function test_alerts_list_and_mark_read(): void
    {
        $user = $this->careUser();
        $user->notify(new PatientAlert('scan', 'Alice was scanned', 'By Bob', 1, 'https://example.test/x'));
        Sanctum::actingAs($user);

        $id = $this->getJson('/api/v1/alerts')->assertOk()
            ->assertJsonPath('data.0.title', 'Alice was scanned')
            ->assertJsonPath('data.0.read', false)
            ->assertJsonPath('unread_count', 1)
            ->json('data.0.id');

        $this->postJson("/api/v1/alerts/{$id}/read")->assertOk()->assertJsonPath('data.read', true);
        $this->assertSame(0, $user->unreadNotifications()->count());

        Sanctum::actingAs(User::factory()->portal()->create());
        $this->postJson("/api/v1/alerts/{$id}/read")->assertNotFound();
    }

    public function test_photo_endpoint_requires_access(): void
    {
        $patient = $this->patientFor();
        Sanctum::actingAs($this->careUser());
        $this->getJson("/api/v1/patients/{$patient->id}/photo")->assertForbidden();

        Sanctum::actingAs(Patient::query()->find($patient->id)->owner);
        $this->getJson("/api/v1/patients/{$patient->id}/photo")->assertNotFound();
    }
}
