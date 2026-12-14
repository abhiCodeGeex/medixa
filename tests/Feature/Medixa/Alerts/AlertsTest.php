<?php

namespace Tests\Feature\Medixa\Alerts;

use App\Events\Medixa\CareNoteAdded;
use App\Events\Medixa\EmergencyAccessed;
use App\Events\Medixa\PatientScanned;
use App\Models\Medixa\AlertSubscription;
use App\Models\Medixa\CareNote;
use App\Models\Medixa\Patient;
use App\Models\User;
use App\Notifications\Medixa\PatientAlert;
use App\Services\Medixa\PushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class AlertsTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private Patient $patient;

    private User $manager;

    private User $family;

    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();
        PushSender::$sent = [];

        $this->manager = $this->careUser(['name' => 'Mia Manager']);
        $this->patient = $this->patientFor($this->manager, ['first_name' => 'Jamie', 'last_name' => 'Nguyen']);
        $this->family = $this->userWithLevel($this->patient, 1);
        $this->worker = $this->userWithLevel($this->patient, 2);
    }

    private function subscribe(User $user, array $settings): AlertSubscription
    {
        return AlertSubscription::query()->create(['patient_id' => $this->patient->id, 'user_id' => $user->id] + $settings + [
            'on_scan' => false, 'on_emergency' => false, 'on_incident_note' => false, 'via_email' => false, 'via_push' => false,
        ]);
    }

    public function test_default_recipients_get_emergency_alert_by_mail_and_push(): void
    {
        Notification::fake();

        EmergencyAccessed::dispatch($this->patient, 'alert', 'qr', 'Found at the park', -33.86, 151.2);

        foreach ([$this->manager, $this->family] as $user) {
            Notification::assertSentTo($user, PatientAlert::class, function (PatientAlert $n, array $channels) {
                return $n->alertType === 'emergency_alert'
                    && $n->title === "URGENT: a responder needs Jamie Nguyen's carers"
                    && str_contains($n->body, 'Found at the park')
                    && str_contains($n->body, 'https://www.google.com/maps?q=-33.86,151.2')
                    && $channels === ['database', 'mail'];
            });
        }
        Notification::assertNotSentTo($this->worker, PatientAlert::class);

        $pushed = array_column(PushSender::$sent, 'user_id');
        sort($pushed);
        $expected = [$this->manager->id, $this->family->id];
        sort($expected);
        $this->assertSame($expected, $pushed);
    }

    public function test_support_worker_gets_emergency_alert_when_subscribed(): void
    {
        Notification::fake();
        $this->subscribe($this->worker, ['on_emergency' => true]);

        EmergencyAccessed::dispatch($this->patient, 'alert');

        Notification::assertSentTo($this->worker, PatientAlert::class, fn ($n, $channels) => $channels === ['database']);
        $this->assertNotContains($this->worker->id, array_column(PushSender::$sent, 'user_id'));
    }

    public function test_alerts_are_stored_in_database_and_email_sent_only_with_via_email(): void
    {
        Notification::fake();
        $this->subscribe($this->family, ['on_emergency' => true, 'via_email' => false, 'via_push' => true]);

        EmergencyAccessed::dispatch($this->patient, 'alert');

        Notification::assertSentTo($this->family, PatientAlert::class, fn ($n, $channels) => $channels === ['database']);
        Notification::assertSentTo($this->manager, PatientAlert::class, fn ($n, $channels) => in_array('mail', $channels, true));
        $this->assertContains($this->family->id, array_column(PushSender::$sent, 'user_id'));
    }

    public function test_subscriber_gets_scan_alert_and_actor_is_not_alerted(): void
    {
        $this->subscribe($this->family, ['on_scan' => true]);
        $this->subscribe($this->worker, ['on_scan' => true]);

        PatientScanned::dispatch($this->patient, $this->worker, 'nfc');

        $this->assertSame(1, $this->family->notifications()->count());
        $this->assertSame("{$this->worker->name} scanned Jamie Nguyen's ID", $this->family->notifications()->first()->data['title']);
        $this->assertSame(0, $this->worker->notifications()->count());
        // Nobody gets scan alerts by default.
        $this->assertSame(0, $this->manager->notifications()->count());
    }

    public function test_scan_by_logged_in_user_with_access_dispatches_scan_alert(): void
    {
        $this->subscribe($this->family, ['on_scan' => true]);

        $this->actingAs($this->worker)->get('/m/'.$this->patient->scan_token)->assertRedirect();

        $this->assertSame(1, $this->family->notifications()->count());
    }

    public function test_incident_note_alert_only_for_incident_category_and_not_author(): void
    {
        Notification::fake();

        $general = CareNote::query()->create(['patient_id' => $this->patient->id, 'user_id' => $this->worker->id, 'category' => 'general', 'body' => 'Had lunch']);
        CareNoteAdded::dispatch($general);
        Notification::assertNothingSent();

        $incident = CareNote::query()->create(['patient_id' => $this->patient->id, 'user_id' => $this->manager->id, 'category' => 'incident', 'body' => 'Fell over']);
        CareNoteAdded::dispatch($incident);

        Notification::assertSentTo($this->family, PatientAlert::class, fn ($n) => $n->title === 'Mia Manager logged an incident for Jamie Nguyen');
        Notification::assertNotSentTo($this->manager, PatientAlert::class);
        Notification::assertNotSentTo($this->worker, PatientAlert::class);
    }

    public function test_guest_emergency_view_alerts_are_throttled(): void
    {
        $token = $this->patient->scan_token;

        $this->get('/m/'.$token)->assertOk()->assertSee('Alert carers');
        $this->get('/m/'.$token)->assertOk();

        $this->assertSame(1, $this->manager->notifications()->count());
        $this->assertSame("Someone opened Jamie's emergency information", $this->manager->notifications()->first()->data['title']);
        $this->assertSame(2, $this->patient->accessLogs()->where('action', 'emergency_view')->count());
    }

    public function test_outsider_gets_no_alerts(): void
    {
        $outsider = $this->careUser();
        AlertSubscription::query()->create(['patient_id' => $this->patient->id, 'user_id' => $outsider->id, 'on_scan' => true, 'on_emergency' => true, 'on_incident_note' => true, 'via_email' => true, 'via_push' => true]);

        EmergencyAccessed::dispatch($this->patient, 'alert');

        $this->assertSame(0, $outsider->notifications()->count());
    }
}
