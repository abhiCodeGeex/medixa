<?php

namespace Tests\Feature\Mavira;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Users, Devices, Orders and Reports are for owners: they show the owner's own patients, and
 * users (Family / Carer / Doctor) don't see them in the menu.
 */
class ManagerPagesTest extends TestCase
{
    use MaviraTestHelpers, RefreshDatabase;

    public function test_users_do_not_see_owner_only_menu_items(): void
    {
        $patient = $this->patientFor();
        $doctor = $this->userWithLevel($patient, 3);

        $page = $this->actingAs($doctor)->get(route('mavira.dashboard'))->assertOk();
        foreach ([route('mavira.users.index'), route('mavira.devices.index'), route('mavira.orders.index'), route('mavira.reports.index')] as $url) {
            $page->assertDontSee('href="'.$url.'"', false);
        }
        $page->assertSee('href="'.route('mavira.patients.index').'"', false);

        $this->actingAs($patient->owner)->get(route('mavira.dashboard'))
            ->assertSee('href="'.route('mavira.users.index').'"', false)
            ->assertSee('href="'.route('mavira.devices.index').'"', false)
            ->assertSee('href="'.route('mavira.reports.index').'"', false);
    }

    public function test_owner_pages_list_only_the_owners_patients(): void
    {
        $owner = $this->owner();
        $this->patientFor($owner, ['first_name' => 'Zara']);
        $this->patientFor(null, ['first_name' => 'Xavier']);

        $this->actingAs($owner);
        $this->get(route('mavira.devices.index'))->assertOk()->assertSee('Zara')->assertDontSee('Xavier');
        $this->get(route('mavira.reports.index'))->assertOk()->assertDontSee("You don't have any patients yet");
        config(['mavira.features.orders' => true]); // Orders is hidden while the flag is off
        $this->get(route('mavira.orders.create'))->assertOk()->assertSee('Zara')->assertDontSee('Xavier');

        // A user with Edit Profile still manages nothing.
        $editor = $this->userOf($owner, 'doctor', true, [$owner->ownedPatients()->first()]);
        $this->actingAs($editor)->get(route('mavira.devices.index'))->assertOk()->assertDontSee('Zara');
    }
}
