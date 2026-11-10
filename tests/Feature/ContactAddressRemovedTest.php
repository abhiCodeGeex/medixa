<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The street address was taken off the contact page at the client's request; the phone stays. */
class ContactAddressRemovedTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_contact_page_shows_no_street_address(): void
    {
        $this->get(route('marketing.contact'))
            ->assertOk()
            ->assertSee('+61 03 6431 4025')
            ->assertDontSee('Wattle Ave')
            ->assertDontSee('Emu Heights');
    }

    public function test_the_portal_contact_view_shows_no_street_address(): void
    {
        $view = file_get_contents(resource_path('views/filament/portal/pages/contact-us.blade.php'));

        $this->assertStringContainsString('+61 0364314025', $view);
        $this->assertStringNotContainsString('Wattle Ave', $view);
        $this->assertStringNotContainsString('Emu Heights', $view);
    }
}
