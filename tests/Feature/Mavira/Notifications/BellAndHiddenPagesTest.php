<?php

namespace Tests\Feature\Mavira\Notifications;

use App\Models\User;
use App\Notifications\Mavira\SectionAlertUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Feature\Mavira\MaviraTestHelpers;
use Tests\TestCase;

/** The bell + /care/notifications, and the Alerts page / Orders hidden while their flags are off. */
class BellAndHiddenPagesTest extends TestCase
{
    use MaviraTestHelpers, RefreshDatabase;

    private function notify(User $user, int $patientId, string $title = 'Dr Edit updated Red Alerts for Alex Smith'): void
    {
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => SectionAlertUpdated::class,
            'data' => ['title' => $title, 'body' => 'Choking risk', 'patient_id' => $patientId, 'url' => route('mavira.patients.show', $patientId)],
        ]);
    }

    public function test_bell_shows_unread_count_and_latest_for_owners_and_users(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $family = $this->userOf($owner, 'family', false, [$patient]);

        $this->notify($owner, $patient->id);
        $this->notify($owner, $patient->id, 'Second change');

        $this->actingAs($owner)->get(route('mavira.dashboard'))->assertOk()
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-controls="mx-bell-panel"', false)
            ->assertSee('Notifications, 2 unread')
            ->assertSee('data-mx-bell-count aria-hidden="true">2</span>', false)
            ->assertSee('Dr Edit updated Red Alerts for Alex Smith')
            ->assertSee('Mark all as read');

        // Every account type gets the bell, also with nothing unread.
        $this->actingAs($family)->get(route('mavira.patients.index'))->assertOk()
            ->assertSee('id="mx-bell-btn"', false)
            ->assertDontSee('data-mx-bell-count', false)
            ->assertSee('No notifications yet.');
    }

    public function test_links_saved_under_an_old_site_address_open_on_the_current_one(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $this->notify($owner, $patient->id);
        $row = $owner->notifications()->first();

        // Saved while the site ran on a since-stopped tunnel address.
        $row->forceFill(['data' => array_merge($row->data, ['url' => 'https://old-tunnel.trycloudflare.com/care/patients/'.$patient->id.'?tab=x#sec-red_alerts'])])->save();
        $this->actingAs($owner)->get(route('mavira.notifications.open', $row->id))
            ->assertRedirect(url('/care/patients/'.$patient->id).'?tab=x#sec-red_alerts');

        // A saved link without a path falls back to the notifications list.
        $row->forceFill(['data' => array_merge($row->data, ['url' => 'https://elsewhere.example'])])->save();
        $this->actingAs($owner)->get(route('mavira.notifications.open', $row->id))
            ->assertRedirect(route('mavira.notifications.index'));
    }

    public function test_open_marks_read_and_goes_to_patient_and_mark_all_read(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $this->notify($owner, $patient->id);
        $this->notify($owner, $patient->id, 'Second change');

        $first = $owner->notifications()->first();
        $this->actingAs($owner)->get(route('mavira.notifications.open', $first->id))
            ->assertRedirect(route('mavira.patients.show', $patient));
        $this->assertNotNull($first->fresh()->read_at);
        $this->assertSame(1, $owner->unreadNotifications()->count());

        // Someone else's notification is not found.
        $this->actingAs($this->owner())->get(route('mavira.notifications.open', $first->id))->assertNotFound();

        $this->actingAs($owner)->from(route('mavira.dashboard'))->post(route('mavira.notifications.read-all'))
            ->assertRedirect(route('mavira.dashboard'));
        $this->assertSame(0, $owner->unreadNotifications()->count());
    }

    public function test_notifications_page_lists_and_paginates(): void
    {
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        for ($i = 1; $i <= 22; $i++) {
            $this->notify($owner, $patient->id, 'Change number '.$i);
        }

        $this->actingAs($owner)->get(route('mavira.notifications.index'))->assertOk()
            ->assertSee('All notifications')
            ->assertSee('22 unread')
            ->assertSee('class="mx-pager"', false);
    }

    public function test_guests_cannot_see_notifications(): void
    {
        $this->get(route('mavira.notifications.index'))->assertRedirect();
    }

    public function test_alerts_page_and_orders_are_hidden_while_flags_are_off(): void
    {
        config(['mavira.features.alerts_page' => false, 'mavira.features.orders' => false]);
        $owner = $this->owner();
        $patient = $this->patientFor($owner);
        $doctor = $this->userOf($owner, 'doctor', true, [$patient]);

        foreach ([$owner, $doctor] as $user) {
            $this->actingAs($user)->get(route('mavira.dashboard'))->assertOk()
                ->assertDontSee('href="'.url('/care/alerts').'"', false)
                ->assertDontSee('href="'.url('/care/orders').'"', false)
                ->assertDontSee('>Alerts<', false)
                ->assertDontSee('>Orders<', false);
        }

        $this->actingAs($owner);
        $this->get('/care/alerts')->assertNotFound();
        $this->put('/care/alerts/preferences', ['prefs' => []])->assertNotFound();
        $this->get('/care/orders')->assertNotFound();
        $this->get('/care/orders/new')->assertNotFound();
        $this->post('/care/orders', [])->assertNotFound();
        $this->get(route('mavira.devices.index'))->assertOk()->assertDontSee('Order card / wristband');
    }

    public function test_flags_on_bring_them_back(): void
    {
        config(['mavira.features.alerts_page' => true, 'mavira.features.orders' => true]);
        $owner = $this->owner();

        $this->actingAs($owner)->get(route('mavira.dashboard'))->assertOk()
            ->assertSee('href="'.route('mavira.alerts.index').'"', false)
            ->assertSee('href="'.route('mavira.orders.index').'"', false);
        $this->get('/care/alerts')->assertOk();
        $this->get('/care/orders')->assertOk();
    }

    public function test_public_scan_alert_still_reaches_the_bell_with_the_page_off(): void
    {
        config(['mavira.features.alerts_page' => false]);
        $owner = $this->owner();
        $patient = $this->patientFor($owner);

        $this->post('/m/'.$patient->scan_token.'/alert', ['message' => 'Help'])->assertOk();

        $this->assertSame(1, $owner->unreadNotifications()->count());
        $this->actingAs($owner)->get(route('mavira.notifications.index'))->assertOk()->assertSee('Help');
    }
}
