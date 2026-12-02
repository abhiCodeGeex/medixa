<?php

namespace Tests\Feature\Medixa\Devices;

use App\Models\Medixa\Participant;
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

    public function test_a_new_participant_gets_qr_and_wristband_short_links(): void
    {
        $this->connectService();
        $participant = $this->participantFor()->fresh();

        $this->assertStringStartsWith('http://s.test/', $participant->qr_short_url);
        $this->assertStringStartsWith('http://s.test/', $participant->nfc_short_url);
        $this->assertNotSame($participant->qr_short_url, $participant->nfc_short_url);

        // The service got the real scan links, tagged with the participant.
        Http::assertSent(fn (Request $r) => $r['url'] === $participant->scanUrl() && $r['external_id'] === 'medixa-participant-'.$participant->id.'-qr'
            && $r->hasHeader('Authorization', 'Bearer test-key'));
        Http::assertSent(fn (Request $r) => $r['url'] === $participant->scanUrl().'?t=nfc' && $r['external_id'] === 'medixa-participant-'.$participant->id.'-nfc');

        // Devices page and ID card show and write the short links.
        $this->actingAs($participant->owner)->get(route('medixa.devices.index'))
            ->assertOk()->assertSee($participant->qr_short_url)->assertSee('data-nfc-write="'.$participant->nfc_short_url.'"', false);
        $this->actingAs($participant->owner)->get(route('medixa.devices.card', $participant))
            ->assertOk()->assertSee($participant->nfc_short_url);
    }

    public function test_replacing_the_id_makes_new_short_links(): void
    {
        $this->connectService();
        $participant = $this->participantFor()->fresh();
        $oldQr = $participant->qr_short_url;

        $this->actingAs($participant->owner)->post(route('medixa.devices.replace', $participant))->assertRedirect();

        $fresh = $participant->fresh();
        $this->assertNotSame($oldQr, $fresh->qr_short_url);
        $this->assertNotNull($fresh->qr_short_url);
        Http::assertSent(fn (Request $r) => $r['url'] === $fresh->scanUrl());
    }

    public function test_without_a_shortener_the_long_links_are_used(): void
    {
        config(['scanlink.tinyurl_service.url' => null, 'scanlink.tinyurl_service.key' => null, 'scanlink.short_url_api_token' => null]);
        Http::fake();
        $participant = $this->participantFor()->fresh();

        $this->assertNull($participant->qr_short_url);
        $this->assertSame($participant->scanUrl(), $participant->qrLink());
        $this->assertSame($participant->scanUrl().'?t=nfc', $participant->nfcLink());
        Http::assertNothingSent();
    }

    public function test_when_the_service_is_down_the_long_links_still_work(): void
    {
        config(['scanlink.tinyurl_service.url' => 'http://tinyurl.test', 'scanlink.tinyurl_service.key' => 'test-key']);
        Http::fake(['tinyurl.test/*' => Http::response(['message' => 'down'], 503)]);

        $participant = $this->participantFor()->fresh();

        $this->assertNull($participant->qr_short_url);
        $this->assertSame($participant->scanUrl(), $participant->qrLink());
        $this->actingAs($participant->owner)->get(route('medixa.devices.index'))->assertOk()->assertSee($participant->scanUrl());
    }

    public function test_the_backfill_command_fills_missing_links(): void
    {
        config(['scanlink.tinyurl_service.url' => null, 'scanlink.tinyurl_service.key' => null, 'scanlink.short_url_api_token' => null]);
        $participant = $this->participantFor();
        $this->assertNull($participant->fresh()->qr_short_url);

        $this->connectService();
        $this->artisan('medixa:short-links')->assertSuccessful();

        $this->assertNotNull($participant->fresh()->qr_short_url);
        $this->assertNotNull($participant->fresh()->nfc_short_url);
    }
}
