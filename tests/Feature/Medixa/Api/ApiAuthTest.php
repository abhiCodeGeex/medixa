<?php

namespace Tests\Feature\Medixa\Api;

use App\Services\Medixa\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private function login(array $overrides = []): TestResponse
    {
        return $this->postJson('/api/v1/auth/token', $overrides + ['password' => 'password', 'device_name' => 'Test phone']);
    }

    public function test_token_login_returns_token_and_user(): void
    {
        $user = $this->careUser();

        $response = $this->login(['email' => $user->email])->assertCreated()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('token_type', 'Bearer');

        $this->assertNotEmpty($response->json('token'));
        $this->assertSame('Test phone', PersonalAccessToken::query()->sole()->name);

        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$response->json('token')])
            ->assertOk()->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.account', 'owner')->assertJsonPath('user.role', null)->assertJsonPath('user.can_edit', true)
            ->assertJsonPath('patients', 0)->assertJsonPath('owner', null)
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'email_verified', 'two_factor_enabled', 'account', 'role', 'role_label', 'can_edit'], 'patients', 'owner']);
    }

    public function test_wrong_password_is_rejected_and_rate_limited(): void
    {
        $user = $this->careUser();

        for ($i = 0; $i < 5; $i++) {
            $this->login(['email' => $user->email, 'password' => 'nope'])->assertStatus(422)->assertJsonPath('error', 'invalid_credentials');
        }

        $this->login(['email' => $user->email])->assertStatus(429)->assertJsonPath('error', 'too_many_attempts');
        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    public function test_two_factor_required_then_code_and_recovery_code_work(): void
    {
        $user = $this->careUser();
        $tf = app(TwoFactor::class);
        $secret = $tf->generateSecret();
        $codes = $tf->enable($user, $secret);

        $this->login(['email' => $user->email])->assertStatus(422)->assertJsonPath('error', 'two_factor_required');
        $this->login(['email' => $user->email, 'code' => '000000'])->assertStatus(422)->assertJsonPath('error', 'two_factor_required');
        $this->assertSame(0, PersonalAccessToken::query()->count());

        $this->login(['email' => $user->email, 'code' => $tf->currentCode($secret)])->assertCreated()->assertJsonStructure(['token']);
        $this->login(['email' => $user->email, 'recovery_code' => $codes[0]])->assertCreated();
        $this->login(['email' => $user->email, 'recovery_code' => $codes[0]])->assertStatus(422); // used up
    }

    public function test_unverified_email_gets_403(): void
    {
        $user = $this->careUser(['email_verified_at' => null]);

        $this->login(['email' => $user->email])->assertForbidden()->assertJsonPath('error', 'email_unverified');
    }

    public function test_required_two_factor_not_set_up_gets_403(): void
    {
        config(['medixa.two_factor_required_for' => ['owner', 'edit']]);
        $participant = $this->participantFor();
        $clinician = $this->userWithLevel($participant, 3);

        $this->login(['email' => $clinician->email])->assertForbidden()->assertJsonPath('error', 'two_factor_setup_required');

        // An existing token stops working too.
        $token = $clinician->createToken('old')->plainTextToken;
        $this->getJson('/api/v1/participants', ['Authorization' => 'Bearer '.$token])
            ->assertForbidden()->assertJsonPath('error', 'two_factor_setup_required');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = $this->careUser();
        $token = $this->login(['email' => $user->email])->json('token');
        $other = $user->createToken('watch')->plainTextToken;

        $this->postJson('/api/v1/auth/logout', [], ['Authorization' => 'Bearer '.$token])->assertOk();
        $this->assertSame(['watch'], PersonalAccessToken::query()->pluck('name')->all());

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$other])->assertOk();
    }

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/v1/participants')->assertUnauthorized();
    }
}
