<?php

namespace Tests\Feature\Medixa\Scan;

use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class ScanFlowTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private function seeded(): Patient
    {
        $patient = $this->patientFor(null, ['first_name' => 'Jamie', 'last_name' => 'Nguyen']);
        $patient->section('allergies')->update(['data' => ['adrenaline_autoinjector' => true, 'items' => [['allergen' => 'Penicillin']]], 'visibility' => ['public' => true]]);
        $patient->section('medications')->update(['data' => ['items' => [['medicine' => 'Epilim 200mg']]], 'visibility' => ['public' => true]]);
        $patient->section('details')->update(['data' => ['ndis_number' => '430999888']]);

        return $patient->fresh();
    }

    public function test_guest_scan_shows_public_sections_only_and_logs(): void
    {
        $patient = $this->seeded();
        $this->assertNull($patient->last_accessed_at);

        $response = $this->get('/m/'.$patient->scan_token);

        $response->assertOk()
            ->assertSee('Jamie N.')
            ->assertDontSee('Nguyen')
            ->assertSee('Penicillin')
            ->assertSee('Epilim 200mg')
            ->assertDontSee('430999888')
            ->assertSee('Log in to see more')
            ->assertSee('noindex,nofollow', false);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $this->assertDatabaseHas('medixa_access_logs', ['patient_id' => $patient->id, 'action' => 'emergency_view', 'method' => 'qr']);
        $this->assertNotNull($patient->fresh()->last_accessed_at);
        $this->assertSame(url('/m/'.$patient->scan_token), session('url.intended'));
    }

    public function test_hidden_public_section_is_not_shown(): void
    {
        $patient = $this->seeded();
        $patient->section('allergies')->update(['visibility' => ['show' => false, 'public' => true]]);

        $this->get('/m/'.$patient->scan_token)->assertOk()->assertDontSee('Penicillin')->assertSee('Epilim 200mg');
    }

    public function test_public_emergency_view_off_shows_only_login(): void
    {
        config(['medixa.public_emergency_view' => false]);
        $patient = $this->seeded();

        $this->get('/m/'.$patient->scan_token)->assertOk()
            ->assertDontSee('Penicillin')->assertDontSee('Jamie')->assertSee('Log in to see more');
        $this->assertDatabaseMissing('medixa_access_logs', ['action' => 'emergency_view']);
    }

    public function test_inactive_and_unknown_tokens_404(): void
    {
        $patient = $this->patientFor(null, ['id_active' => false]);

        $this->get('/m/'.$patient->scan_token)->assertNotFound()->assertSee('This ID is not active');
        $this->get('/m/'.str_repeat('x', 40))->assertNotFound();
    }

    public function test_logged_in_user_with_access_is_redirected_and_scan_logged(): void
    {
        $patient = $this->seeded();
        $worker = $this->userWithLevel($patient, 2);

        $this->actingAs($worker)->get('/m/'.$patient->scan_token)
            ->assertRedirect(url('/care/patients/'.$patient->id.'?via=qr'));

        $this->assertDatabaseHas('medixa_access_logs', ['patient_id' => $patient->id, 'user_id' => $worker->id, 'action' => 'scan', 'method' => 'qr']);
    }

    public function test_nfc_tap_logs_method_nfc(): void
    {
        $patient = $this->seeded();
        $worker = $this->userWithLevel($patient, 2);

        $this->actingAs($worker)->get('/m/'.$patient->scan_token.'?t=nfc')
            ->assertRedirect(url('/care/patients/'.$patient->id.'?via=nfc'));
        $this->assertSame('nfc', AccessLog::query()->where('action', 'scan')->value('method'));
    }

    public function test_logged_in_user_without_access_gets_403_with_emergency_info(): void
    {
        $patient = $this->seeded();

        $this->actingAs($this->careUser())->get('/m/'.$patient->scan_token)
            ->assertForbidden()
            ->assertSee("You don't have access to this patient. Ask the patient's owner to add you.", false)
            ->assertSee('Penicillin')
            ->assertDontSee('430999888');
    }
}
