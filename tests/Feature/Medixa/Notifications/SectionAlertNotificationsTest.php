<?php

namespace Tests\Feature\Medixa\Notifications;

use App\Models\Medixa\Participant;
use App\Models\User;
use App\Notifications\Medixa\SectionAlertUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/**
 * Changes to Red Alerts / High Risk Health Conditions are sent (email + bell) to the patient's
 * owner and the assigned users who can see the section, not to the person who made the change.
 */
class SectionAlertNotificationsTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private Participant $patient;

    private User $owner;

    private User $editor;

    private User $carer;

    private User $family;

    private User $otherPatientUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->owner(['name' => 'Sarah Owner']);
        $this->patient = $this->participantFor($this->owner, ['first_name' => 'Alex', 'last_name' => 'Smith']);
        $this->editor = $this->userOf($this->owner, 'doctor', true, [$this->patient], ['name' => 'Dr Edit']);
        $this->carer = $this->userOf($this->owner, 'carer', false, [$this->patient]);
        $this->family = $this->userOf($this->owner, 'family', false, [$this->patient]);
        // A user of the same owner who is not assigned this patient.
        $this->otherPatientUser = $this->userOf($this->owner, 'carer', false, [$this->participantFor($this->owner)]);

        // Family may not see Red Alerts on this patient.
        $this->patient->section('red_alerts')->update(['visibility' => ['family' => false]]);
    }

    private function saveRedAlerts(User $as, array $items): TestResponse
    {
        return $this->actingAs($as)->put(
            route('medixa.participants.sections.update', [$this->patient, 'red_alerts']),
            ['items' => $items],
        );
    }

    public function test_edit_profile_user_editing_red_alerts_notifies_owner_and_users_who_can_see_it(): void
    {
        Notification::fake();

        $this->saveRedAlerts($this->editor, [['alert' => 'Choking risk', 'what_to_do' => 'Cut food small']])
            ->assertRedirect(route('medixa.participants.show', $this->patient));

        foreach ([$this->owner, $this->carer] as $user) {
            Notification::assertSentTo($user, SectionAlertUpdated::class, function (SectionAlertUpdated $n, array $channels) use ($user): bool {
                $data = $n->toArray($user);
                $mail = $n->toMail($user);

                return $channels === ['mail', 'database']
                    && $data['title'] === 'Dr Edit updated Red Alerts for Alex Smith'
                    && str_contains($data['body'], 'Choking risk – Cut food small')
                    && $data['url'] === route('medixa.participants.show', $this->patient)
                    && $mail->actionText === 'Open patient'
                    && $mail->actionUrl === route('medixa.participants.show', $this->patient)
                    && in_array('• Choking risk – Cut food small', $mail->introLines, true);
            });
        }

        Notification::assertNotSentTo($this->editor, SectionAlertUpdated::class);
        Notification::assertNotSentTo($this->family, SectionAlertUpdated::class);
        Notification::assertNotSentTo($this->otherPatientUser, SectionAlertUpdated::class);
    }

    public function test_notifications_are_stored_for_the_bell(): void
    {
        $this->saveRedAlerts($this->editor, [['alert' => 'Wanders', 'what_to_do' => '']])->assertRedirect();

        $this->assertSame(1, $this->owner->notifications()->where('type', SectionAlertUpdated::class)->count());
        $this->assertSame(1, $this->carer->notifications()->where('type', SectionAlertUpdated::class)->count());
        $this->assertSame(0, $this->editor->notifications()->count());
        $this->assertSame(0, $this->family->notifications()->count());
        $this->assertSame('Dr Edit updated Red Alerts for Alex Smith', $this->owner->notifications()->first()->data['title']);
    }

    public function test_unchanged_save_sends_nothing(): void
    {
        $this->saveRedAlerts($this->owner, [['alert' => 'Choking risk', 'what_to_do' => 'Cut food small']])->assertRedirect();

        Notification::fake();
        $this->saveRedAlerts($this->editor, [['alert' => ' Choking risk ', 'what_to_do' => 'Cut food small']])->assertRedirect();
        Notification::assertNothingSent();

        // An empty form on an empty section is no change either.
        $this->actingAs($this->owner)->put(route('medixa.participants.sections.update', [$this->patient, 'high_risk']), [])->assertRedirect();
        Notification::assertNothingSent();
    }

    public function test_owner_edit_of_high_risk_and_clearing_notify_the_others(): void
    {
        Notification::fake();

        $this->actingAs($this->owner)->put(route('medixa.participants.sections.update', [$this->patient, 'high_risk']), [
            'blood_type' => 'O+',
            'items' => [['condition' => 'Epilepsy', 'risk_plan' => 'Midazolam']],
        ])->assertRedirect();

        Notification::assertSentTo($this->editor, SectionAlertUpdated::class, fn (SectionAlertUpdated $n): bool => $n->title() === 'Sarah Owner updated High Risk Health Conditions for Alex Smith'
            && $n->lines === ['Epilepsy – Midazolam', 'Blood type: O+']);
        Notification::assertSentTo([$this->carer, $this->family], SectionAlertUpdated::class);
        Notification::assertNotSentTo($this->owner, SectionAlertUpdated::class);

        Notification::fake();
        $this->actingAs($this->editor)->delete(route('medixa.participants.sections.destroy', [$this->patient, 'high_risk']))->assertRedirect();
        Notification::assertSentTo($this->owner, SectionAlertUpdated::class, fn (SectionAlertUpdated $n): bool => $n->lines === []);
        Notification::assertNotSentTo($this->editor, SectionAlertUpdated::class);

        // Clearing an already empty section is no change.
        Notification::fake();
        $this->actingAs($this->editor)->delete(route('medixa.participants.sections.destroy', [$this->patient, 'high_risk']))->assertRedirect();
        Notification::assertNothingSent();
    }

    public function test_other_sections_send_nothing(): void
    {
        Notification::fake();

        $this->actingAs($this->owner)->put(route('medixa.participants.sections.update', [$this->patient, 'diagnosis']), ['triggers' => 'Noise'])->assertRedirect();

        Notification::assertNothingSent();
    }
}
