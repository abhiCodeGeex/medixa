<?php

namespace Tests\Feature\Medixa\Site;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** The requirement says "ID card or NFC wristband": no separate "bracelet". */
class WristbandNamingTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_there_is_no_bracelet_id_type(): void
    {
        $this->assertArrayNotHasKey('bracelet', config('medixa.id_types'));
        $this->assertSame(['qr', 'nfc', 'qr_nfc'], array_keys(config('medixa.id_types')));

        $participant = $this->participantFor();
        $this->actingAs($participant->owner)
            ->patch(route('medixa.devices.update', $participant), ['id_type' => 'bracelet'])
            ->assertSessionHasErrors('id_type');
    }

    public function test_the_public_site_says_wristband_and_the_old_address_redirects(): void
    {
        $this->get('/id-and-bracelet')->assertRedirect('/id-and-wristband');

        foreach (['/', '/how-it-works', '/id-and-wristband', '/resources', '/security', '/terms-of-use'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('bracelet');
        }
        $this->get('/')->assertSee('ID &amp; wristband', false)->assertSee('Tap the wristband');
    }
}
