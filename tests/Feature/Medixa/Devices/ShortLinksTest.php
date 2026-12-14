<?php

namespace Tests\Feature\Medixa\Devices;

use App\Models\Medixa\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** QR and wristband links use the same TinyURL service as ScanLink, with the long link as fallback. */
class ShortLinksTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private int $counter = 0;

    private function connectService(): void
    {
        config([
            'scanlink.tinyurl_service.url' => 'http://tinyurl.test',
            'scanlink.tinyurl_service.key' => 'test-key',
            'scanlink.short_url_api_token' => null,
        ]);
        Http::fake([
            'tinyurl.test/api/v1/short-urls' => function (Request $request) {
                $this->counter++;

                return Http::response(['data' => [
                    'code' => 'CODE'.$this->counter,
                    'short_url' => 'http://s.test/CODE'.$this->counter,
                    'long_url' => $request['url'],
                    'external_id' => $request['external_id'],
                ]], 201);
            },
        ]);
    }

    public function test_a_new_patient_gets_qr_and_wristband_short_links(): void
    {
        $this->connectService();
        $patient = $this->patientFor()->fresh();

        $this->assertStringStartsWith('http://s.test/', $patient->qr_short_url);
        $this->assertStringStartsWith('http://s.test/', $patient->nfc_short_url);
        $this->assertNotSame($patient->qr_short_url, $patient->nfc_short_url);

        // The service got the real scan links, tagged with the patient.
        Http::assertSent(fn (Request $r) => $r['url'] === $patient->scanUrl() && $r['external_id'] === 'medixa-patient-'.$patient->id.'-qr'
            && $r->hasHeader('Authorization', 'Bearer test-key'));
        Http::assertSent(fn (Request $r) => $r['url'] === $patient->scanUrl().'?t=nfc' && $r['external_id'] === 'medixa-patient-'.$patient->id.'-nfc');

        // Devices page and ID card show and write the short links.
        $this->actingAs($patient->owner)->get(route('medixa.devices.index'))
            ->assertOk()->assertSee($patient->qr_short_url)->assertSee('data-nfc-write="'.$patient->nfc_short_url.'"', false);
        $this->actingAs($patient->owner)->get(route('medixa.devices.card', $patient))
            ->assertOk()->assertSee($patient->nfc_short_url);
    }

    public function test_replacing_the_id_makes_new_short_links(): void
    {
        $this->connectService();
        $patient = $this->patientFor()->fresh();
        $oldQr = $patient->qr_short_url;

        $this->actingAs($patient->owner)->post(route('medixa.devices.replace', $patient))->assertRedirect();

        $fresh = $patient->fresh();
        $this->assertNotSame($oldQr, $fresh->qr_short_url);
        $this->assertNotNull($fresh->qr_short_url);
        Http::assertSent(fn (Request $r) => $r['url'] === $fresh->scanUrl());
    }

    public function test_without_a_shortener_the_long_links_are_used(): void
    {
        config(['scanlink.tinyurl_service.url' => null, 'scanlink.tinyurl_service.key' => null, 'scanlink.short_url_api_token' => null]);
        Http::fake();
        $patient = $this->patientFor()->fresh();

        $this->assertNull($patient->qr_short_url);
        $this->assertSame($patient->scanUrl(), $patient->qrLink());
        $this->assertSame($patient->scanUrl().'?t=nfc', $patient->nfcLink());
        Http::assertNothingSent();
    }

    public function test_when_the_service_is_down_the_long_links_still_work(): void
    {
        config(['scanlink.tinyurl_service.url' => 'http://tinyurl.test', 'scanlink.tinyurl_service.key' => 'test-key']);
        Http::fake(['tinyurl.test/*' => Http::response(['message' => 'down'], 503)]);

        $patient = $this->patientFor()->fresh();

        $this->assertNull($patient->qr_short_url);
        $this->assertSame($patient->scanUrl(), $patient->qrLink());
        $this->actingAs($patient->owner)->get(route('medixa.devices.index'))->assertOk()->assertSee($patient->scanUrl());
    }

    public function test_the_backfill_command_fills_missing_links(): void
    {
        config(['scanlink.tinyurl_service.url' => null, 'scanlink.tinyurl_service.key' => null, 'scanlink.short_url_api_token' => null]);
        $patient = $this->patientFor();
        $this->assertNull($patient->fresh()->qr_short_url);

        $this->connectService();
        $this->artisan('medixa:short-links')->assertSuccessful();

        $this->assertNotNull($patient->fresh()->qr_short_url);
        $this->assertNotNull($patient->fresh()->nfc_short_url);
    }
}
