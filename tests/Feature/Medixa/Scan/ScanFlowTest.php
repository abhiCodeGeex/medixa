<?php

namespace Tests\Feature\Medixa\Scan;

use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class ScanFlowTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private function seeded(): Participant
    {
        $participant = $this->participantFor(null, ['first_name' => 'Jamie', 'last_name' => 'Nguyen']);
        $participant->section('allergies')->update(['data' => ['adrenaline_autoinjector' => true, 'items' => [['allergen' => 'Penicillin']]], 'visibility' => ['public' => true]]);
        $participant->section('medications')->update(['data' => ['items' => [['medicine' => 'Epilim 200mg']]], 'visibility' => ['public' => true]]);
        $participant->section('details')->update(['data' => ['ndis_number' => '430999888']]);

        return $participant->fresh();
    }

    public function test_guest_scan_shows_public_sections_only_and_logs(): void
    {
        $participant = $this->seeded();
        $this->assertNull($participant->last_accessed_at);

        $response = $this->get('/m/'.$participant->scan_token);

        $response->assertOk()
            ->assertSee('Jamie N.')
            ->assertDontSee('Nguyen')
            ->assertSee('Penicillin')
            ->assertSee('Epilim 200mg')
            ->assertDontSee('430999888')
            ->assertSee('Log in to see more')
            ->assertSee('noindex,nofollow', false);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $this->assertDatabaseHas('medixa_access_logs', ['participant_id' => $participant->id, 'action' => 'emergency_view', 'method' => 'qr']);
        $this->assertNotNull($participant->fresh()->last_accessed_at);
        $this->assertSame(url('/m/'.$participant->scan_token), session('url.intended'));
    }

    public function test_hidden_public_section_is_not_shown(): void
    {
        $participant = $this->seeded();
        $participant->section('allergies')->update(['visibility' => ['show' => false, 'public' => true]]);

        $this->get('/m/'.$participant->scan_token)->assertOk()->assertDontSee('Penicillin')->assertSee('Epilim 200mg');
    }

    public function test_public_emergency_view_off_shows_only_login(): void
    {
        config(['medixa.public_emergency_view' => false]);
        $participant = $this->seeded();

        $this->get('/m/'.$participant->scan_token)->assertOk()
            ->assertDontSee('Penicillin')->assertDontSee('Jamie')->assertSee('Log in to see more');
        $this->assertDatabaseMissing('medixa_access_logs', ['action' => 'emergency_view']);
    }

    public function test_inactive_and_unknown_tokens_404(): void
    {
        $participant = $this->participantFor(null, ['id_active' => false]);

        $this->get('/m/'.$participant->scan_token)->assertNotFound()->assertSee('This ID is not active');
        $this->get('/m/'.str_repeat('x', 40))->assertNotFound();
    }

    public function test_logged_in_user_with_access_is_redirected_and_scan_logged(): void
    {
        $participant = $this->seeded();
        $worker = $this->userWithLevel($participant, 2);

        $this->actingAs($worker)->get('/m/'.$participant->scan_token)
            ->assertRedirect(url('/care/patients/'.$participant->id.'?via=qr'));

        $this->assertDatabaseHas('medixa_access_logs', ['participant_id' => $participant->id, 'user_id' => $worker->id, 'action' => 'scan', 'method' => 'qr']);
    }

    public function test_nfc_tap_logs_method_nfc(): void
    {
        $participant = $this->seeded();
        $worker = $this->userWithLevel($participant, 2);

        $this->actingAs($worker)->get('/m/'.$participant->scan_token.'?t=nfc')
            ->assertRedirect(url('/care/patients/'.$participant->id.'?via=nfc'));
        $this->assertSame('nfc', AccessLog::query()->where('action', 'scan')->value('method'));
    }

    public function test_logged_in_user_without_access_gets_403_with_emergency_info(): void
    {
        $participant = $this->seeded();

        $this->actingAs($this->careUser())->get('/m/'.$participant->scan_token)
            ->assertForbidden()
            ->assertSee("You don't have access to this patient. Ask the patient's owner to add you.", false)
            ->assertSee('Penicillin')
            ->assertDontSee('430999888');
    }
}
