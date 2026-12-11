<?php

namespace Tests\Feature\Medixa\Scan;

use App\Services\Medixa\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class DevicesTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_devices_page_lists_only_managed_participants(): void
    {
        $manager = $this->careUser();
        $mine = $this->participantFor($manager, ['first_name' => 'Managedperson']);
        $other = $this->participantFor(null, ['first_name' => 'Supportedonly']);
        $this->grant($manager, $other, 2);
        $this->participantFor(null, ['first_name' => 'Strangerperson']);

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
        $participant = $this->participantFor(null, ['id_type' => 'qr']);

        $this->actingAs($participant->owner)->patch('/care/patients/'.$participant->id.'/device', ['id_type' => 'nfc'])
            ->assertRedirect(route('medixa.devices.index'));
        $this->actingAs($participant->owner)->patch('/care/patients/'.$participant->id.'/device', ['id_active' => 0]);

        $fresh = $participant->fresh();
        $this->assertSame('nfc', $fresh->id_type);
        $this->assertFalse($fresh->id_active);
        $this->assertDatabaseHas('medixa_access_logs', ['participant_id' => $participant->id, 'action' => 'id_changed', 'detail' => 'ID deactivated']);
        $this->get('/m/'.$fresh->scan_token)->assertNotFound();
    }

    public function test_non_manager_gets_403_on_device_actions(): void
    {
        $participant = $this->participantFor();
        $worker = $this->userWithLevel($participant, 3);

        $this->actingAs($worker)->patch('/care/patients/'.$participant->id.'/device', ['id_active' => 0])->assertForbidden();
        $this->actingAs($worker)->post('/care/patients/'.$participant->id.'/device/replace')->assertForbidden();
        $this->actingAs($worker)->get('/care/patients/'.$participant->id.'/id-card')->assertForbidden();
        $this->assertTrue($participant->fresh()->id_active);
    }

    public function test_replace_token_makes_old_url_404(): void
    {
        $participant = $this->participantFor();
        $oldToken = $participant->scan_token;

        $this->actingAs($participant->owner)->post('/care/patients/'.$participant->id.'/device/replace')
            ->assertRedirect(route('medixa.devices.index'));
        auth()->logout();

        $fresh = $participant->fresh();
        $this->assertNotSame($oldToken, $fresh->scan_token);
        $this->get('/m/'.$oldToken)->assertNotFound();
        $this->get('/m/'.$fresh->scan_token)->assertOk();
        $this->assertDatabaseHas('medixa_access_logs', ['participant_id' => $participant->id, 'action' => 'id_changed']);
    }

    public function test_qr_svg_for_user_with_access_and_403_for_outsider(): void
    {
        $participant = $this->participantFor();
        $family = $this->userWithLevel($participant, 1);

        $response = $this->actingAs($family)->get('/care/patients/'.$participant->id.'/qr.svg');
        $response->assertOk();
        $this->assertStringStartsWith('image/svg+xml', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $response->getContent());

        $this->actingAs($this->careUser())->get('/care/patients/'.$participant->id.'/qr.svg')->assertForbidden();
    }

    public function test_id_card_renders_name_qr_and_nfc_instructions(): void
    {
        $participant = $this->participantFor(null, ['first_name' => 'Avery', 'last_name' => 'Cardholder']);

        $this->actingAs($participant->owner)->get('/care/patients/'.$participant->id.'/id-card')->assertOk()
            ->assertSee('Avery Cardholder')
            ->assertSee('MEDIXA')
            ->assertSee('Scan to securely access patient information')
            ->assertSee($participant->scanUrl().'?t=nfc')
            ->assertSee('<svg', false);
    }

    public function test_devices_page_has_nfc_write_button_and_order_link(): void
    {
        config(['medixa.features.orders' => true]); // the order link only shows while Orders is on
        $participant = $this->participantFor(null, ['first_name' => 'Nfcwriter']);

        $this->actingAs($participant->owner)->get('/care/devices')->assertOk()
            ->assertSee('data-nfc-write="'.e($participant->scanUrl().'?t=nfc').'"', false)
            ->assertSee('Write to NFC tag')
            ->assertSee('Lock tag (permanent)')
            ->assertSee("'NDEFReader' in window", false)
            ->assertSee('makeReadOnly', false)
            ->assertSee('NTAG213/215')
            ->assertSee(route('medixa.orders.create', ['participant' => $participant->id]), false)
            ->assertSee('Order card / wristband');
    }

    public function test_id_card_has_nfc_write_button_and_order_link(): void
    {
        config(['medixa.features.orders' => true]); // the order link only shows while Orders is on
        $participant = $this->participantFor();

        $this->actingAs($participant->owner)->get('/care/patients/'.$participant->id.'/id-card')->assertOk()
            ->assertSee('data-nfc-write="'.e($participant->scanUrl().'?t=nfc').'"', false)
            ->assertSee('Write to NFC tag')
            ->assertSee(route('medixa.orders.create', ['participant' => $participant->id]), false);
    }

    public function test_qr_service_returns_sized_svg(): void
    {
        $svg = app(QrCodeService::class)->svg('https://example.test/m/abc', 300);

        $this->assertStringStartsWith('<svg', ltrim($svg));
        $this->assertStringContainsString('width="300"', $svg);
    }
}
