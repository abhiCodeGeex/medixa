<?php

namespace Tests\Feature\Mavira\Auth;

use App\Models\User;
use App\Services\Mavira\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Mavira\MaviraTestHelpers;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use MaviraTestHelpers, RefreshDatabase;

    private function userWith2fa(): array
    {
        $user = $this->careUser(['email' => 'nurse@example.test', 'password' => Hash::make('Secret123')]);
        $twoFactor = app(TwoFactor::class);
        $secret = $twoFactor->generateSecret();
        $codes = $twoFactor->enable($user, $secret);

        return [$user->fresh(), $secret, $codes];
    }

    public function test_settings_page_shows_qr_and_turning_on_needs_a_valid_code(): void
    {
        $user = $this->careUser();

        $this->actingAs($user)->get('/care/settings')->assertOk()->assertSee('Two-factor authentication');
        $this->actingAs($user)->get('/care/settings/two-factor')->assertOk()->assertSee('<svg', false)->assertSee('Setup key');

        $secret = session('mavira.2fa.setup_secret');
        $this->assertNotEmpty($secret);

        $this->actingAs($user)->post('/care/settings/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->app_authentication_secret);

        $code = app(TwoFactor::class)->currentCode($secret);
        $this->actingAs($user)->post('/care/settings/two-factor', ['code' => $code])
            ->assertRedirect(route('mavira.settings.two-factor'))
            ->assertSessionHas('mavira.2fa.recovery_codes');

        $fresh = $user->fresh();
        $this->assertSame($secret, $fresh->app_authentication_secret);
        $this->assertCount(TwoFactor::RECOVERY_CODE_COUNT, $fresh->app_authentication_recovery_codes);

        // Stored encrypted, codes stored hashed.
        $raw = \DB::table('users')->where('id', $user->id)->first();
        $this->assertStringNotContainsString($secret, (string) $raw->app_authentication_secret);
    }

    public function test_login_with_2fa_requires_a_code(): void
    {
        [$user, $secret] = $this->userWith2fa();

        $this->post('/care/login', ['email' => 'nurse@example.test', 'password' => 'Secret123'])
            ->assertRedirect(route('mavira.two-factor.challenge'));
        $this->assertGuest();

        $this->get('/care/two-factor-challenge')->assertOk()->assertSee('Enter your code');
        $this->get('/care')->assertRedirect('/care/login');

        $this->post('/care/two-factor-challenge', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/care/two-factor-challenge', ['code' => app(TwoFactor::class)->currentCode($secret)])
            ->assertRedirect(route('mavira.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_same_code_cannot_be_used_twice(): void
    {
        [, $secret] = $this->userWith2fa();
        $twoFactor = app(TwoFactor::class);
        $code = $twoFactor->currentCode($secret);

        $this->assertTrue($twoFactor->verify($secret, $code));
        $this->assertFalse($twoFactor->verify($secret, $code));
    }

    public function test_wrong_password_never_reaches_the_challenge(): void
    {
        $this->userWith2fa();

        $this->post('/care/login', ['email' => 'nurse@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->get('/care/two-factor-challenge')->assertRedirect(route('mavira.login'));
    }

    public function test_recovery_code_logs_in_once(): void
    {
        [$user, , $codes] = $this->userWith2fa();

        $this->post('/care/login', ['email' => 'nurse@example.test', 'password' => 'Secret123']);
        $this->post('/care/two-factor-challenge', ['recovery_code' => $codes[0]])->assertRedirect(route('mavira.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertCount(TwoFactor::RECOVERY_CODE_COUNT - 1, $user->fresh()->app_authentication_recovery_codes);

        $this->post('/care/logout');
        $this->post('/care/login', ['email' => 'nurse@example.test', 'password' => 'Secret123']);
        $this->post('/care/two-factor-challenge', ['recovery_code' => $codes[0]])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_pending_login_expires(): void
    {
        $this->userWith2fa();
        $this->post('/care/login', ['email' => 'nurse@example.test', 'password' => 'Secret123']);

        $this->travel(11)->minutes();

        $this->get('/care/two-factor-challenge')->assertRedirect(route('mavira.login'));
    }

    public function test_challenge_is_rate_limited(): void
    {
        Cache::flush();
        $this->userWith2fa();
        $this->post('/care/login', ['email' => 'nurse@example.test', 'password' => 'Secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/care/two-factor-challenge', ['code' => '111111']);
        }

        // The wait shown counts down, so it can read 59 or 60 seconds depending on timing.
        $this->post('/care/two-factor-challenge', ['code' => '111111'])->assertSessionHasErrors('code');
        $this->assertMatchesRegularExpression('/^Too many attempts\. Try again in \d+ seconds\.$/', session('errors')->first('code'));
    }

    public function test_turning_off_and_new_codes_need_the_current_password(): void
    {
        [$user] = $this->userWith2fa();

        $this->actingAs($user)->delete('/care/settings/two-factor', ['current_password' => 'nope'])->assertSessionHasErrors('current_password');
        $this->assertNotNull($user->fresh()->app_authentication_secret);

        $old = $user->fresh()->app_authentication_recovery_codes;
        $this->actingAs($user)->post('/care/settings/two-factor/recovery-codes', ['current_password' => 'Secret123'])
            ->assertSessionHas('mavira.2fa.recovery_codes');
        $this->assertNotEquals($old, $user->fresh()->app_authentication_recovery_codes);

        $this->actingAs($user)->delete('/care/settings/two-factor', ['current_password' => 'Secret123'])
            ->assertRedirect(route('mavira.settings.two-factor'));
        $this->assertNull($user->fresh()->app_authentication_secret);
        $this->assertNull($user->fresh()->app_authentication_recovery_codes);
    }

    public function test_password_reset_does_not_skip_two_factor(): void
    {
        [$user] = $this->userWith2fa();
        $token = \Illuminate\Support\Facades\Password::broker('users')->createToken($user);

        $this->post('/care/reset-password', [
            'token' => $token, 'email' => 'nurse@example.test',
            'password' => 'NewPass123', 'password_confirmation' => 'NewPass123',
        ]);
        $this->assertGuest();

        $this->post('/care/login', ['email' => 'nurse@example.test', 'password' => 'NewPass123'])
            ->assertRedirect(route('mavira.two-factor.challenge'));
        $this->assertGuest();
        $this->assertInstanceOf(User::class, $user);
    }
}
