<?php

namespace Tests\Feature\Mavira\Scan;

use App\Services\Mavira\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Mavira\MaviraTestHelpers;
use Tests\TestCase;

class DevicesTest extends TestCase
{
    use MaviraTestHelpers, RefreshDatabase;

    public function test_devices_page_lists_only_managed_patients(): void
    {
        $manager = $this->careUser();
        $mine = $this->patientFor($manager, ['first_name' => 'Managedperson']);
        $other = $this->patientFor(null, ['first_name' => 'Supportedonly']);
        $this->grant($manager, $other, 2);
        $this->patientFor(null, ['first_name' => 'Strangerperson']);

        $this->actingAs($manager)->get('/care/devices')->assertOk()
            ->assertSee('Managedperson')
            ->assertSee($mine->scanUrl())
            ->assertDontSee('Supportedonly')
            ->assertDontSee('Strangerperson');
    }

    public function test_guest_is_sent_to_login_from_devices(): void
    {
        $this->get('/care/devices')->assertRedirect('/care/login');
    }

    public function test_manager_can_change_type_and_deactivate(): void
    {
        $patient = $this->patientFor(null, ['id_type' => 'qr']);

        $this->actingAs($patient->owner)->patch('/care/patients/'.$patient->id.'/device', ['id_type' => 'nfc'])
            ->assertRedirect(route('mavira.devices.index'));
        $this->actingAs($patient->owner)->patch('/care/patients/'.$patient->id.'/device', ['id_active' => 0]);

        $fresh = $patient->fresh();
        $this->assertSame('nfc', $fresh->id_type);
        $this->assertFalse($fresh->id_active);
        $this->assertDatabaseHas('mavira_access_logs', ['patient_id' => $patient->id, 'action' => 'id_changed', 'detail' => 'ID deactivated']);
        $this->get('/m/'.$fresh->scan_token)->assertNotFound();
    }

    public function test_non_manager_gets_403_on_device_actions(): void
    {
        $patient = $this->patientFor();
        $worker = $this->userWithLevel($patient, 3);

        $this->actingAs($worker)->patch('/care/patients/'.$patient->id.'/device', ['id_active' => 0])->assertForbidden();
        $this->actingAs($worker)->post('/care/patients/'.$patient->id.'/device/replace')->assertForbidden();
        $this->actingAs($worker)->get('/care/patients/'.$patient->id.'/id-card')->assertForbidden();
        $this->assertTrue($patient->fresh()->id_active);
    }

    public function test_replace_token_makes_old_url_404(): void
    {
        $patient = $this->patientFor();
        $oldToken = $patient->scan_token;

        $this->actingAs($patient->owner)->post('/care/patients/'.$patient->id.'/device/replace')
            ->assertRedirect(route('mavira.devices.index'));
        auth()->logout();

        $fresh = $patient->fresh();
        $this->assertNotSame($oldToken, $fresh->scan_token);
        $this->get('/m/'.$oldToken)->assertNotFound();
        $this->get('/m/'.$fresh->scan_token)->assertOk();
        $this->assertDatabaseHas('mavira_access_logs', ['patient_id' => $patient->id, 'action' => 'id_changed']);
    }

    public function test_qr_svg_for_user_with_access_and_403_for_outsider(): void
    {
        $patient = $this->patientFor();
        $family = $this->userWithLevel($patient, 1);

        $response = $this->actingAs($family)->get('/care/patients/'.$patient->id.'/qr.svg');
        $response->assertOk();
        $this->assertStringStartsWith('image/svg+xml', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $response->getContent());

        $this->actingAs($this->careUser())->get('/care/patients/'.$patient->id.'/qr.svg')->assertForbidden();
    }

    public function test_id_card_renders_name_qr_and_nfc_instructions(): void
    {
        $patient = $this->patientFor(null, ['first_name' => 'Avery', 'last_name' => 'Cardholder']);

        $this->actingAs($patient->owner)->get('/care/patients/'.$patient->id.'/id-card')->assertOk()
            ->assertSee('Avery Cardholder')
            ->assertSee('MAVIRA HEALTH')
            ->assertSee('Scan to securely access patient information')
            ->assertSee($patient->scanUrl().'?t=nfc')
            ->assertSee('<svg', false);
    }

    public function test_devices_page_has_nfc_write_button_and_order_link(): void
    {
        config(['mavira.features.orders' => true]); // the order link only shows while Orders is on
        $patient = $this->patientFor(null, ['first_name' => 'Nfcwriter']);

        $this->actingAs($patient->owner)->get('/care/devices')->assertOk()
            ->assertSee('data-nfc-write="'.e($patient->scanUrl().'?t=nfc').'"', false)
            ->assertSee('Write to NFC tag')
            ->assertSee('Lock tag (permanent)')
            ->assertSee("'NDEFReader' in window", false)
            ->assertSee('makeReadOnly', false)
            ->assertSee('NTAG213/215')
            ->assertSee(route('mavira.orders.create', ['patient' => $patient->id]), false)
            ->assertSee('Order card / wristband');
    }

    public function test_id_card_has_nfc_write_button_and_order_link(): void
    {
        config(['mavira.features.orders' => true]); // the order link only shows while Orders is on
        $patient = $this->patientFor();

        $this->actingAs($patient->owner)->get('/care/patients/'.$patient->id.'/id-card')->assertOk()
            ->assertSee('data-nfc-write="'.e($patient->scanUrl().'?t=nfc').'"', false)
            ->assertSee('Write to NFC tag')
            ->assertSee(route('mavira.orders.create', ['patient' => $patient->id]), false);
    }

    public function test_qr_service_returns_sized_svg(): void
    {
        $svg = app(QrCodeService::class)->svg('https://example.test/m/abc', 300);

        $this->assertStringStartsWith('<svg', ltrim($svg));
        $this->assertStringContainsString('width="300"', $svg);
    }
}
