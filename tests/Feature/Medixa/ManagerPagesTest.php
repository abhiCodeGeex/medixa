<?php

namespace Tests\Feature\Medixa;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Users, Devices, Orders and Reports are for owners: they show the owner's own patients, and
 * users (Family / Carer / Doctor) don't see them in the menu.
 */
class ManagerPagesTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_users_do_not_see_owner_only_menu_items(): void
    {
        $participant = $this->participantFor();
        $doctor = $this->userWithLevel($participant, 3);

        $page = $this->actingAs($doctor)->get(route('medixa.dashboard'))->assertOk();
        foreach ([route('medixa.users.index'), route('medixa.devices.index'), route('medixa.orders.index'), route('medixa.reports.index')] as $url) {
            $page->assertDontSee('href="'.$url.'"', false);
        }
        $page->assertSee('href="'.route('medixa.participants.index').'"', false);

        $this->actingAs($participant->owner)->get(route('medixa.dashboard'))
            ->assertSee('href="'.route('medixa.users.index').'"', false)
            ->assertSee('href="'.route('medixa.devices.index').'"', false)
            ->assertSee('href="'.route('medixa.reports.index').'"', false);
    }

    public function test_owner_pages_list_only_the_owners_patients(): void
    {
        $owner = $this->owner();
        $this->participantFor($owner, ['first_name' => 'Zara']);
        $this->participantFor(null, ['first_name' => 'Xavier']);

        $this->actingAs($owner);
        $this->get(route('medixa.devices.index'))->assertOk()->assertSee('Zara')->assertDontSee('Xavier');
        $this->get(route('medixa.reports.index'))->assertOk()->assertDontSee("You don't have any patients yet");
        config(['medixa.features.orders' => true]); // Orders is hidden while the flag is off
        $this->get(route('medixa.orders.create'))->assertOk()->assertSee('Zara')->assertDontSee('Xavier');

        // A user with Edit Profile still manages nothing.
        $editor = $this->userOf($owner, 'doctor', true, [$owner->ownedPatients()->first()]);
        $this->actingAs($editor)->get(route('medixa.devices.index'))->assertOk()->assertDontSee('Zara');
    }
}
