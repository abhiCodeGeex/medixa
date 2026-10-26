<?php

namespace Tests\Feature\Portal;

use App\Enums\UserType;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\EquipmentType;
use App\Models\Profile;
use App\Models\User;
use App\Models\VocUser;
use App\Support\LoginEntrance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A client signed in at the main login, going back to the home page and clicking "VOCC Login",
 * was sent straight into the VOC dashboard with the client's profiles - without ever signing in
 * as a card holder. /voclogin now only skips the form for a session that came in at the VOCC door,
 * and signing in at either door ends any login the browser already had.
 */
class VocLoginWhileSignedInTest extends TestCase
{
    use RefreshDatabase;

    private function primaryClientUser(): User
    {
        $client = Client::factory()->create();
        $member = ClientUser::factory()->primary()->create([
            'client_id' => $client->id,
            'email' => 'boss-voclogin@yopmail.com',
            'status' => true,
            'is_password_change' => true,
        ]);
        $member->refresh();
        $user = User::query()->findOrFail($member->auth_user_id);
        $user->update(['user_type' => UserType::Portal, 'admin_role' => null]);

        return $user->fresh();
    }

    #[Test]
    public function a_signed_in_client_gets_the_vocc_sign_in_form_not_the_dashboard(): void
    {
        $user = $this->primaryClientUser();
        $this->actingAs($user)->withSession([LoginEntrance::SESSION_KEY => LoginEntrance::CLIENT]);

        $this->get('/voclogin')
            ->assertOk()
            ->assertSee('VOCC card holder login')
            ->assertSee('name="password"', false)
            ->assertSee('You are signed in as boss-voclogin@yopmail.com');
    }

    #[Test]
    public function a_signed_in_admin_gets_the_vocc_sign_in_form_too(): void
    {
        $admin = User::factory()->create(['user_type' => UserType::Admin, 'email' => 'staff-voclogin@yopmail.com']);
        $this->actingAs($admin)->withSession([LoginEntrance::SESSION_KEY => LoginEntrance::ADMIN]);

        $this->get('/voclogin')->assertOk()->assertSee('VOCC card holder login');
    }

    #[Test]
    public function a_vocc_session_still_goes_straight_to_its_card(): void
    {
        $user = $this->primaryClientUser();
        $this->actingAs($user)->withSession([LoginEntrance::SESSION_KEY => LoginEntrance::VOC]);

        $this->get('/voclogin')->assertRedirect('/portal/voc-dashboard');
    }

    #[Test]
    public function signing_in_at_the_vocc_door_ends_the_client_session_first(): void
    {
        $client = $this->primaryClientUser();

        $typeId = (int) EquipmentType::query()->updateOrCreate(['slag' => 'voc'], ['name' => 'VOCC'])->id;
        $profile = Profile::factory()->create([
            'client_id' => Client::factory()->create()->id, 'type_id' => $typeId,
            'code_profile_name' => 'HOLDER-CARD', 'name' => 'HOLDER-CARD', 'deleted' => 0, 'update_or_not' => true,
        ]);
        VocUser::query()->create([
            'voc_user_id' => ((int) VocUser::query()->max('voc_user_id')) + 1,
            'profile_id' => $profile->id,
            'email' => 'holder-voclogin@yopmail.com',
            'password' => 'Card@67890',
        ]);

        $this->actingAs($client)->withSession([LoginEntrance::SESSION_KEY => LoginEntrance::CLIENT, 'left_over' => 'client-only']);

        $this->post('/voclogin', ['email' => 'holder-voclogin@yopmail.com', 'password' => 'Card@67890'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/portal/voc-dashboard');

        $this->assertNotSame($client->id, auth()->id(), 'the client is no longer the signed-in person');
        $this->assertSame(LoginEntrance::VOC, session(LoginEntrance::SESSION_KEY));
        $this->assertNull(session('left_over'), 'nothing from the client session carries over');
    }

    #[Test]
    public function a_wrong_vocc_password_does_not_disturb_the_existing_login(): void
    {
        $user = $this->primaryClientUser();
        $this->actingAs($user)->withSession([LoginEntrance::SESSION_KEY => LoginEntrance::CLIENT]);

        $this->from('/voclogin')->post('/voclogin', ['email' => 'nobody@yopmail.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertAuthenticatedAs($user);
    }
}
