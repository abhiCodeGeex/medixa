<?php

namespace Tests\Feature\Medixa\Dashboard;

use App\Models\Medixa\CareNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_guest_is_redirected_to_care_login(): void
    {
        $this->get('/care')->assertRedirect('/care/login');
        $this->get('/care/care-notes')->assertRedirect('/care/login');
        $this->get('/care/reports')->assertRedirect('/care/login');
        $this->get('/care/settings')->assertRedirect('/care/login');
    }

    public function test_dashboard_shows_only_accessible_patients_and_stats(): void
    {
        $user = $this->careUser(['name' => 'Jordan Lee']);
        $mine = $this->participantFor($user, ['first_name' => 'Alice', 'last_name' => 'Walker']);
        $inactive = $this->participantFor($user, ['first_name' => 'Ben', 'last_name' => 'Inactive', 'status' => 'inactive']);
        $shared = $this->participantFor($user, ['first_name' => 'Cara', 'last_name' => 'Shared', 'status' => 'needs_attention', 'id_active' => false]);
        $other = $this->participantFor(null, ['first_name' => 'Zed', 'last_name' => 'Stranger']);

        CareNote::query()->create(['participant_id' => $mine->id, 'user_id' => $user->id, 'category' => 'general', 'body' => 'a']);
        CareNote::query()->create(['participant_id' => $shared->id, 'user_id' => $user->id, 'category' => 'general', 'body' => 'b']);
        $old = CareNote::query()->create(['participant_id' => $mine->id, 'user_id' => $user->id, 'category' => 'general', 'body' => 'c']);
        $old->forceFill(['created_at' => now()->subDays(2)])->save();
        CareNote::query()->create(['participant_id' => $other->id, 'user_id' => $other->owner_user_id, 'category' => 'general', 'body' => 'd']);

        $response = $this->actingAs($user)->get('/care')->assertOk();

        $response->assertSee('Jordan')
            ->assertSee('Alice Walker')->assertSee('Cara Shared')->assertSee('Needs attention')
            ->assertDontSee('Zed Stranger')
            ->assertSee('Add patient')
            ->assertSee('Never');
        $this->assertSame(3, $response->viewData('participantCount'));
        $this->assertSame(1, $response->viewData('activeIds'));   // Alice only (Ben inactive, Cara id off)
        $this->assertSame(2, $response->viewData('notesToday'));
    }

    public function test_search_filters_the_list(): void
    {
        $user = $this->careUser();
        $this->participantFor($user, ['first_name' => 'Alice', 'last_name' => 'Walker']);
        $this->participantFor($user, ['first_name' => 'Bob', 'last_name' => 'Jones']);

        $this->actingAs($user)->get('/care?q=walk')->assertOk()
            ->assertSee('Alice Walker')->assertDontSee('Bob Jones');
        $this->actingAs($user)->get('/care?q=alice+walker')->assertOk()->assertSee('Alice Walker');
    }

    public function test_new_user_sees_empty_state(): void
    {
        $this->actingAs($this->careUser())->get('/care')->assertOk()->assertSee('No patients yet');

        $owner = $this->owner();
        $this->actingAs($this->userOf($owner, 'family'))->get('/care')->assertOk()
            ->assertSee('No patients yet')->assertDontSee('Add patient');
    }
}
