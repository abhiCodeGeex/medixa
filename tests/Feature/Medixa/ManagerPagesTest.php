<?php

namespace Tests\Feature\Medixa;

use App\Models\Medixa\Organisation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Access, Devices, Orders and Reports use one definition of "participants I manage"
 * (level 4 directly or through the team), and only managers see them in the menu.
 */
class ManagerPagesTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_non_managers_do_not_see_manager_only_menu_items(): void
    {
        $participant = $this->participantFor();
        $family = $this->userWithLevel($participant, 1);

        $page = $this->actingAs($family)->get(route('medixa.dashboard'))->assertOk();
        foreach ([route('medixa.access.index'), route('medixa.devices.index'), route('medixa.orders.index'), route('medixa.reports.index')] as $url) {
            $page->assertDontSee('href="'.$url.'"', false);
        }
        $page->assertSee('href="'.route('medixa.participants.index').'"', false)
            ->assertDontSee('href="'.route('medixa.team.index').'"', false);

        $this->actingAs($participant->owner)->get(route('medixa.dashboard'))
            ->assertSee('href="'.route('medixa.devices.index').'"', false)
            ->assertSee('href="'.route('medixa.reports.index').'"', false)
            ->assertSee('href="'.route('medixa.team.index').'"', false);

        // A level-2 team member manages nobody but still sees Team (to see the team or leave it).
        $organisation = \App\Models\Medixa\Organisation::createFor($participant->owner, 'Sunrise Care');
        $worker = $this->careUser();
        $organisation->members()->create(['user_id' => $worker->id, 'level' => 2]);
        $this->actingAs($worker)->get(route('medixa.dashboard'))
            ->assertSee('href="'.route('medixa.team.index').'"', false)
            ->assertDontSee('href="'.route('medixa.devices.index').'"', false);
    }

    public function test_a_team_level_4_manager_sees_the_organisations_participants_on_every_manager_page(): void
    {
        $owner = $this->careUser();
        $organisation = Organisation::createFor($owner, 'Sunrise Care');
        $participant = $this->participantFor($owner, ['first_name' => 'Zara', 'organisation_id' => $organisation->id]);

        // Coordinator: level 4 in the team only, no direct grant on the participant.
        $coordinator = $this->careUser();
        $organisation->members()->create(['user_id' => $coordinator->id, 'level' => 4]);

        $this->actingAs($coordinator);
        $this->get(route('medixa.dashboard'))->assertSee('href="'.route('medixa.devices.index').'"', false);
        $this->get(route('medixa.access.index'))->assertOk()->assertSee('Zara');
        $this->get(route('medixa.devices.index'))->assertOk()->assertSee('Zara');
        $this->get(route('medixa.reports.index'))->assertOk()->assertDontSee("You don't manage any participants yet");
        $this->get(route('medixa.orders.create'))->assertOk()->assertSee('Zara');

        // A level-2 team member manages nothing.
        $worker = $this->careUser();
        $organisation->members()->create(['user_id' => $worker->id, 'level' => 2]);
        $this->actingAs($worker)->get(route('medixa.devices.index'))->assertOk()->assertDontSee('Zara');
    }
}
