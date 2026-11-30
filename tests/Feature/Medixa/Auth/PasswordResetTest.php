<?php

namespace Tests\Feature\Medixa\Auth;

use App\Http\Controllers\Medixa\PasswordResetController;
use App\Notifications\Medixa\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    public function test_login_page_links_to_forgot_password(): void
    {
        $this->get('/care/login')->assertOk()->assertSee(route('medixa.password.request'), false);
        $this->get('/care/forgot-password')->assertOk()->assertSee('Forgot your password?');
    }

    public function test_reset_link_is_emailed_for_a_known_address(): void
    {
        Notification::fake();
        $user = $this->careUser(['email' => 'carer@example.test']);

        $this->post('/care/forgot-password', ['email' => 'carer@example.test'])
            ->assertSessionHas('status', PasswordResetController::SENT_MESSAGE);

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $n) use ($user): bool {
            return str_contains($n->resetUrl($user), '/care/reset-password/'.$n->token)
                && str_contains($n->toMail($user)->actionUrl, '/care/reset-password/');
        });
    }

    public function test_unknown_address_gets_the_same_message_and_no_email(): void
    {
        Notification::fake();

        $this->post('/care/forgot-password', ['email' => 'nobody@example.test'])
            ->assertSessionHas('status', PasswordResetController::SENT_MESSAGE);

        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = $this->careUser(['email' => 'carer@example.test']);
        $token = Password::broker('users')->createToken($user);

        $this->get('/care/reset-password/'.$token.'?email=carer@example.test')->assertOk()->assertSee('Set a new password');

        $this->post('/care/reset-password', [
            'token' => $token,
            'email' => 'carer@example.test',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertRedirect(route('medixa.login'));

        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));
        $this->assertGuest();

        // The token is single use.
        $this->post('/care/reset-password', [
            'token' => $token, 'email' => 'carer@example.test',
            'password' => 'Another123', 'password_confirmation' => 'Another123',
        ])->assertSessionHasErrors('email');
    }

    public function test_bad_token_and_weak_password_are_rejected(): void
    {
        $user = $this->careUser(['email' => 'carer@example.test']);

        $this->post('/care/reset-password', [
            'token' => 'not-a-real-token', 'email' => 'carer@example.test',
            'password' => 'NewPass123', 'password_confirmation' => 'NewPass123',
        ])->assertSessionHasErrors('email');

        $token = Password::broker('users')->createToken($user);
        $this->post('/care/reset-password', [
            'token' => $token, 'email' => 'carer@example.test',
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertFalse(Hash::check('NewPass123', $user->fresh()->password));
    }
}
