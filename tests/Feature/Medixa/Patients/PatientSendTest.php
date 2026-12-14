<?php

namespace Tests\Feature\Medixa\Patients;

use App\Http\Controllers\Medixa\PatientSendController;
use App\Mail\Medixa\PatientProfileLinkMail;
use App\Models\Medixa\AccessLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** "Send to" on the owner's patient page: email a link to the patient's profile. */
class PatientSendTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_owner_sends_the_care_link_to_an_assigned_user(): void
    {
        $owner = $this->owner(['name' => 'Olivia Owner']);
        $patient = $this->patientFor($owner, ['first_name' => 'Jane', 'last_name' => 'Citizen']);
        $user = $this->userOf($owner, 'doctor', false, [$patient], ['name' => 'Dr Who', 'email' => 'doc@example.com']);

        $this->actingAs($owner)->post(route('medixa.patients.send', $patient), ['user_id' => $user->id, 'message' => 'Please review.'])
            ->assertRedirect(route('medixa.patients.show', $patient).'#send')
            ->assertSessionHas('status', 'Profile link sent to Dr Who (doc@example.com).');

        Mail::assertSent(PatientProfileLinkMail::class, function (PatientProfileLinkMail $mail) use ($patient): bool {
            $html = $mail->render();

            return $mail->hasTo('doc@example.com')
                && ! $mail->public
                && $mail->url === route('medixa.patients.show', $patient)
                && str_contains($html, route('medixa.patients.show', $patient))
                && ! str_contains($html, $patient->scanUrl())
                && str_contains($html, 'Please review.')
                && $mail->hasSubject("Olivia Owner shared Jane Citizen's profile with you");
        });
        $this->assertTrue(AccessLog::query()->where('action', 'profile_sent')->where('patient_id', $patient->id)->exists());
    }

    public function test_owner_sends_the_public_scan_link_to_an_email_address(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);

        $this->actingAs($owner)->post(route('medixa.patients.send', $patient), ['email' => 'friend@example.org'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Profile link sent to friend@example.org.');

        Mail::assertSent(PatientProfileLinkMail::class, function (PatientProfileLinkMail $mail) use ($patient): bool {
            $html = $mail->render();

            return $mail->hasTo('friend@example.org')
                && $mail->public
                && str_contains($html, $patient->qrLink())
                && str_contains($html, 'only the information marked Public')
                && ! str_contains($html, route('medixa.patients.show', $patient));
        });
    }

    public function test_message_is_escaped(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);

        $this->actingAs($owner)->post(route('medixa.patients.send', $patient), [
            'email' => 'friend@example.org', 'message' => '<script>alert(1)</script> hi',
        ])->assertSessionHasNoErrors();

        Mail::assertSent(PatientProfileLinkMail::class, function (PatientProfileLinkMail $mail): bool {
            $html = $mail->render();

            return ! str_contains($html, '<script>alert(1)</script>')
                && str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt; hi');
        });
    }

    public function test_message_is_limited_to_1000_characters(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);

        $this->actingAs($owner)->post(route('medixa.patients.send', $patient), [
            'email' => 'friend@example.org', 'message' => str_repeat('a', 1001),
        ])->assertSessionHasErrors('message', null, 'send');

        Mail::assertNothingSent();
    }

    public function test_users_cannot_send(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $user = $this->userOf($owner, 'doctor', true, [$patient]);

        $this->actingAs($user)->post(route('medixa.patients.send', $patient), ['email' => 'friend@example.org'])
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_other_owners_patient_is_refused(): void
    {
        $patient = $this->patientFor($this->owner());

        $status = $this->actingAs($this->owner())
            ->post(route('medixa.patients.send', $patient), ['email' => 'friend@example.org'])
            ->getStatusCode();

        $this->assertContains($status, [403, 404]);
        Mail::assertNothingSent();
    }

    public function test_user_not_assigned_to_this_patient_is_rejected(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $other = $this->patientFor($owner);
        $user = $this->userOf($owner, 'carer', false, [$other]);

        $this->actingAs($owner)->post(route('medixa.patients.send', $patient), ['user_id' => $user->id])
            ->assertRedirect(route('medixa.patients.show', $patient).'#send')
            ->assertSessionHasErrors('user_id', null, 'send');

        Mail::assertNothingSent();
    }

    public function test_neither_user_nor_email_is_rejected(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);

        $this->actingAs($owner)->post(route('medixa.patients.send', $patient), ['message' => 'Hi'])
            ->assertSessionHasErrors(['user_id', 'email'], null, 'send');

        Mail::assertNothingSent();
    }

    public function test_recipients_lists_the_patients_users(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $user = $this->userOf($owner, 'family', false, [$patient], ['name' => 'Ann Family', 'email' => 'ann@example.com']);
        $this->userOf($owner, 'carer', false, [$this->patientFor($owner)]);

        $this->assertSame([
            ['id' => $user->id, 'name' => 'Ann Family', 'email' => 'ann@example.com', 'role' => 'Family'],
        ], PatientSendController::recipients($patient)->all());
    }
}
