<?php

namespace Tests\Feature\Medixa\Alerts;

use App\Events\Medixa\EmergencyAccessed;
use App\Models\Medixa\AlertSubscription;
use App\Models\Medixa\Participant;
use App\Models\User;
use App\Services\Medixa\PushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class PublicAlertAndInboxTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private Participant $participant;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        config(['medixa.features.alerts_page' => true]); // the Alerts page 404s while the flag is off
        PushSender::$sent = [];
        $this->manager = $this->careUser();
        $this->participant = $this->participantFor($this->manager, ['first_name' => 'Jamie', 'last_name' => 'Nguyen']);
    }

    private function alertUrl(?Participant $participant = null): string
    {
        return '/m/'.($participant ?? $this->participant)->scan_token.'/alert';
    }

    public function test_public_alert_carers_logs_and_alerts(): void
    {
        $this->post($this->alertUrl(), ['message' => 'Found him wandering', 'latitude' => '-33.8688', 'longitude' => '151.2093'])
            ->assertOk()
            ->assertSee('Carers have been alerted');

        $this->assertDatabaseHas('medixa_access_logs', ['participant_id' => $this->participant->id, 'action' => 'emergency_alert', 'method' => 'qr', 'user_id' => null]);

        $alert = $this->manager->notifications()->first();
        $this->assertNotNull($alert);
        $this->assertSame('emergency_alert', $alert->data['alert_type']);
        $this->assertStringContainsString('Found him wandering', $alert->data['body']);
        $this->assertStringContainsString('https://www.google.com/maps?q=-33.8688,151.2093', $alert->data['body']);
        $this->assertContains($this->manager->id, array_column(PushSender::$sent, 'user_id'));
    }

    public function test_public_alert_dispatches_event_with_message(): void
    {
        Event::fake([EmergencyAccessed::class]);

        $this->post($this->alertUrl(), ['message' => 'Help'])->assertOk();

        Event::assertDispatched(EmergencyAccessed::class, fn ($e) => $e->kind === 'alert' && $e->message === 'Help' && $e->latitude === null);
    }

    public function test_public_alert_validates(): void
    {
        $this->post($this->alertUrl(), ['message' => str_repeat('x', 501)])->assertSessionHasErrors('message');
        $this->post($this->alertUrl(), ['latitude' => '200', 'longitude' => '10'])->assertSessionHasErrors('latitude');

        $this->assertDatabaseMissing('medixa_access_logs', ['action' => 'emergency_alert']);
        $this->assertSame(0, $this->manager->notifications()->count());
    }

    public function test_public_alert_cooldown_per_token(): void
    {
        $this->post($this->alertUrl())->assertOk();
        $this->post($this->alertUrl())->assertStatus(429)->assertSee('Carers were already alerted');

        $this->assertSame(1, $this->participant->accessLogs()->where('action', 'emergency_alert')->count());
        $this->assertSame(1, $this->manager->notifications()->count());
    }

    public function test_public_alert_404_when_inactive_or_public_view_off(): void
    {
        $inactive = $this->participantFor(null, ['id_active' => false]);
        $this->post($this->alertUrl($inactive))->assertNotFound();
        $this->post('/m/'.str_repeat('x', 40).'/alert')->assertNotFound();

        config(['medixa.public_emergency_view' => false]);
        $this->post($this->alertUrl())->assertNotFound();
        $this->get('/m/'.$this->participant->scan_token)->assertOk()->assertDontSee('Alert carers');

        $this->assertDatabaseMissing('medixa_access_logs', ['action' => 'emergency_alert']);
    }

    public function test_inbox_lists_alerts_and_marks_read(): void
    {
        $this->post($this->alertUrl(), ['message' => 'Need you'])->assertOk();
        $notification = $this->manager->notifications()->first();

        $this->actingAs($this->manager)->get(route('medixa.alerts.index'))
            ->assertOk()
            ->assertSee("URGENT: a responder needs Jamie Nguyen's carers")
            ->assertSee('1 unread')
            ->assertSee('Enable notifications on this device')
            ->assertSee('medixa-vapid-key', false);

        $this->actingAs($this->manager)->post(route('medixa.alerts.read', $notification->id))->assertRedirect(route('medixa.alerts.index'));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_all_read_and_open(): void
    {
        $this->post($this->alertUrl())->assertOk();
        $notification = $this->manager->notifications()->first();

        $this->actingAs($this->manager)->get(route('medixa.alerts.open', $notification->id))
            ->assertRedirect($notification->data['url']);
        $this->assertNotNull($notification->fresh()->read_at);

        $notification->update(['read_at' => null]);
        $this->actingAs($this->manager)->post(route('medixa.alerts.read-all'))->assertRedirect();
        $this->assertSame(0, $this->manager->unreadNotifications()->count());

        // Someone else's alert cannot be opened.
        $this->actingAs($this->careUser())->get(route('medixa.alerts.open', $notification->id))->assertNotFound();
    }

    public function test_inbox_requires_login(): void
    {
        $this->get(route('medixa.alerts.index'))->assertRedirect();
    }

    public function test_preferences_save(): void
    {
        $worker = $this->userWithLevel($this->participant, 2);

        $this->actingAs($worker)->get(route('medixa.alerts.index'))->assertOk()->assertSee('Jamie Nguyen');

        $this->actingAs($worker)->put(route('medixa.alerts.preferences'), ['prefs' => [
            $this->participant->id => ['on_scan' => '1', 'on_emergency' => '0', 'on_incident_note' => '1', 'via_email' => '1', 'via_push' => '0'],
        ]])->assertRedirect(route('medixa.alerts.index'));

        $this->assertDatabaseHas('medixa_alert_subscriptions', [
            'participant_id' => $this->participant->id, 'user_id' => $worker->id,
            'on_scan' => true, 'on_emergency' => false, 'on_incident_note' => true, 'via_email' => true, 'via_push' => false,
        ]);

        // Updating keeps a single row.
        $this->actingAs($worker)->put(route('medixa.alerts.preferences'), ['prefs' => [
            $this->participant->id => ['on_scan' => '0'],
        ]])->assertRedirect();
        $this->assertSame(1, AlertSubscription::query()->where('user_id', $worker->id)->count());
        $this->assertFalse(AlertSubscription::query()->where('user_id', $worker->id)->value('on_scan'));
    }

    public function test_outsider_cannot_set_preferences(): void
    {
        $outsider = $this->careUser();

        $this->actingAs($outsider)->put(route('medixa.alerts.preferences'), ['prefs' => [
            $this->participant->id => ['on_scan' => '1', 'on_emergency' => '1'],
        ]])->assertForbidden();

        $this->assertDatabaseMissing('medixa_alert_subscriptions', ['user_id' => $outsider->id]);
        $this->actingAs($outsider)->get(route('medixa.alerts.index'))->assertOk()->assertDontSee('Jamie Nguyen');
    }
}
