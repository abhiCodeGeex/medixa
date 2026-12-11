<?php

namespace Tests\Feature\Medixa\Auth;

use App\Models\Medixa\Invitation;
use App\Notifications\Medixa\VerifyEmailNotification;
use App\Services\Medixa\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** Email confirmation, required two-factor for levels 3-4, and the ScanLink site switch. */
class MedixaAccountRulesTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    // ------------------------------------------------------------ email verification

    public function test_registering_sends_a_confirmation_email_and_holds_the_user(): void
    {
        Notification::fake();

        $this->post('/care/register', [
            'name' => 'New Carer', 'email' => 'new@example.test',
            'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ]);

        $user = \App\Models\User::query()->where('email', 'new@example.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmailNotification::class);

        $this->get('/care')->assertRedirect(route('medixa.verification.notice'));
        $this->get('/care/patients')->assertRedirect(route('medixa.verification.notice'));
        $this->get('/care/verify-email')->assertOk()->assertSee('Confirm your email');

        // Registration already sent the link: opening the page does not send a second one.
        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
    }

    public function test_an_existing_unconfirmed_account_gets_a_link_when_the_page_first_opens(): void
    {
        Notification::fake();
        $user = $this->careUser(['email_verified_at' => null]);

        $this->actingAs($user)->get('/care')->assertRedirect(route('medixa.verification.notice'));
        $this->actingAs($user)->get('/care/verify-email')->assertOk();
        $this->actingAs($user)->get('/care/verify-email')->assertOk();

        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
    }

    public function test_the_signed_link_confirms_the_email(): void
    {
        $user = $this->careUser(['email_verified_at' => null]);
        $url = (new VerifyEmailNotification)->verificationUrl($user);

        $this->actingAs($user)->get($url)->assertRedirect(route('medixa.dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->actingAs($user->fresh())->get('/care')->assertOk();
    }

    public function test_tampered_or_someone_elses_link_is_rejected(): void
    {
        $user = $this->careUser(['email_verified_at' => null]);
        $other = $this->careUser(['email_verified_at' => null]);

        $this->actingAs($user)->get(route('medixa.verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))->assertForbidden();

        $othersLink = URL::temporarySignedRoute('medixa.verification.verify', now()->addHour(), ['id' => $other->id, 'hash' => sha1($other->email)]);
        $this->actingAs($user)->get($othersLink)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_and_accepting_an_invitation_confirms_the_email(): void
    {
        Notification::fake();
        $participant = $this->participantFor();
        $user = $this->careUser(['email' => 'invitee@example.test', 'email_verified_at' => null]);

        $this->actingAs($user)->post('/care/verify-email/resend')->assertSessionHas('status');
        Notification::assertSentTo($user, VerifyEmailNotification::class);

        $user->forceFill(['care_account' => 'user', 'owner_id' => $participant->owner_user_id, 'care_role' => 'carer'])->save();
        $invitation = Invitation::query()->create(['kind' => 'user', 'user_id' => $user->id, 'owner_id' => $participant->owner_user_id, 'email' => 'invitee@example.test']);
        $this->actingAs($user)->post(route('medixa.invitations.accept', $invitation->token), ['name' => 'Invitee', 'password' => 'secret123', 'password_confirmation' => 'secret123'])->assertRedirect();
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    // ------------------------------------------------------------ required two-factor

    public function test_owners_and_edit_profile_users_must_turn_on_two_factor(): void
    {
        config(['medixa.two_factor_required_for' => ['owner', 'edit']]);
        $participant = $this->participantFor();
        $nurse = $this->userWithLevel($participant, 3);
        $worker = $this->userWithLevel($participant, 2);

        $this->actingAs($nurse)->get('/care')->assertRedirect(route('medixa.settings.two-factor'));
        $this->actingAs($nurse)->get('/care/patients/'.$participant->id)->assertRedirect(route('medixa.settings.two-factor'));
        $this->actingAs($nurse)->get('/care/settings/two-factor')->assertOk();
        $this->actingAs($participant->owner)->get('/care')->assertRedirect(route('medixa.settings.two-factor'));

        // A view-only user is not required.
        $this->actingAs($worker)->get('/care')->assertOk();

        // Once on, the nurse gets in.
        app(TwoFactor::class)->enable($nurse, app(TwoFactor::class)->generateSecret());
        $this->actingAs($nurse->fresh())->get('/care')->assertOk();
    }

    public function test_every_user_can_be_required(): void
    {
        config(['medixa.two_factor_required_for' => ['user']]);
        $participant = $this->participantFor();
        $family = $this->userWithLevel($participant, 1);

        $this->actingAs($family)->get('/care')->assertRedirect(route('medixa.settings.two-factor'));
        $this->actingAs($participant->owner)->get('/care')->assertOk();
    }

    public function test_requirement_can_be_switched_off(): void
    {
        config(['medixa.two_factor_required_for' => []]);
        $participant = $this->participantFor();

        $this->actingAs($participant->owner)->get('/care')->assertOk();
    }

    public function test_public_scan_pages_are_not_blocked_for_guests(): void
    {
        config(['medixa.two_factor_required_for' => ['owner', 'edit']]);
        $participant = $this->participantFor();

        $this->get('/m/'.$participant->scan_token)->assertOk();
    }

    // ------------------------------------------------------------ ScanLink site switch

    public function test_scanlink_portal_and_marketing_pages_redirect_when_switched_off(): void
    {
        config(['medixa.scanlink_site' => false]);

        $this->get('/portal')->assertRedirect('/care');
        $this->get('/portal/login')->assertRedirect('/care');
        $this->get('/pricing')->assertRedirect('/');
        $this->get('/privacy')->assertRedirect(route('medixa.site.privacy'));
        $this->get('/terms')->assertRedirect(route('medixa.site.terms'));
        $this->get('/contact')->assertRedirect(route('medixa.site.contact'));

        // Medixa pages and the admin login stay.
        $this->get('/')->assertOk();
        $this->get('/care/login')->assertOk();
        $this->get('/admin/login')->assertOk();
    }

    public function test_scanlink_portal_stays_when_switched_on(): void
    {
        config(['medixa.scanlink_site' => true]);

        $this->get('/pricing')->assertOk();
    }
}
