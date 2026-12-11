<?php

namespace Tests\Feature\Medixa\Orders;

use App\Mail\Medixa\OrderConfirmationMail;
use App\Models\Medixa\Order;
use App\Models\Medixa\Participant;
use App\Services\Medixa\Orders\OrderCalculator;
use App\Services\Medixa\Orders\StripeCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class OrdersTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private const WEBHOOK_SECRET = 'whsec_test_medixa';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config([
            'medixa.features.orders' => true, // Orders is hidden in the care app while the flag is off
            'medixa.stripe.secret' => null,
            'medixa.stripe.webhook_secret' => self::WEBHOOK_SECRET,
            'medixa.shipping_cents' => 995,
            'medixa.free_shipping_from_cents' => 10000,
            'medixa.gst_rate' => 0.10,
            'medixa.products.qr_card.price_cents' => 1500,
            'medixa.products.nfc_wristband.price_cents' => 2900,
            'medixa.products.qr_nfc_bundle.price_cents' => 3900,
        ]);
    }

    private function payload(Participant $participant, array $items, array $extra = []): array
    {
        return [
            'items' => array_map(fn ($i) => $i + ['participant_id' => $participant->id], $items),
            'ship_name' => 'Pat Manager',
            'ship_address' => "1 Test St\nSydney NSW 2000",
            'ship_phone' => '0400 000 000',
        ] + $extra;
    }

    private function fakeStripe(string $paymentStatus = 'unpaid'): object
    {
        $fake = new class extends StripeCheckout
        {
            public array $created = [];

            public string $paymentStatus = 'unpaid';

            public function isConfigured(): bool
            {
                return true;
            }

            public function createSession(Order $order): array
            {
                $this->created[] = $order->reference;

                return ['id' => 'cs_test_'.$order->id, 'url' => 'https://checkout.stripe.test/pay/cs_test_'.$order->id];
            }

            public function retrieveSession(string $sessionId): ?array
            {
                return ['payment_status' => $this->paymentStatus, 'payment_intent' => 'pi_lookup'];
            }

            public function expireSession(string $sessionId): void {}
        };
        $fake->paymentStatus = $paymentStatus;
        $this->app->instance(StripeCheckout::class, $fake);

        return $fake;
    }

    private function signedWebhook(array $event, ?string $secret = null)
    {
        $payload = json_encode($event);
        $t = time();
        $sig = hash_hmac('sha256', $t.'.'.$payload, $secret ?? self::WEBHOOK_SECRET);

        return $this->call('POST', '/api/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => 't='.$t.',v1='.$sig,
        ], $payload);
    }

    private function completedEvent(Order $order, string $paymentStatus = 'paid'): array
    {
        return [
            'id' => 'evt_test_1',
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'data' => ['object' => [
                'id' => 'cs_test_'.$order->id,
                'object' => 'checkout.session',
                'client_reference_id' => $order->reference,
                'metadata' => ['order_id' => (string) $order->id],
                'payment_status' => $paymentStatus,
                'payment_intent' => 'pi_test_123',
                'amount_total' => $order->total_cents,
            ]],
        ];
    }

    public function test_calculator_gst_is_one_eleventh_and_shipping_free_from_threshold(): void
    {
        $calc = app(OrderCalculator::class);

        $small = $calc->calculate([['product' => 'qr_card', 'quantity' => 2]]);
        $this->assertSame(3000, $small['subtotal_cents']);
        $this->assertSame(995, $small['shipping_cents']);
        $this->assertSame(3995, $small['total_cents']);
        $this->assertSame((int) round(3995 / 11), $small['gst_cents']);

        $big = $calc->calculate([['product' => 'nfc_wristband', 'quantity' => 2], ['product' => 'qr_nfc_bundle', 'quantity' => 1], ['product' => 'qr_card', 'quantity' => 1]]);
        $this->assertSame(11200, $big['subtotal_cents']);
        $this->assertSame(0, $big['shipping_cents']);
        $this->assertSame(11200, $big['total_cents']);
        $this->assertSame(1018, $big['gst_cents']);

        $exact = $calc->calculate([['product' => 'qr_card', 'quantity' => 10]]); // 15000 >= 10000
        $this->assertSame(0, $exact['shipping_cents']);
    }

    public function test_invoice_order_uses_config_prices_and_sends_mail(): void
    {
        $participant = $this->participantFor(null, ['first_name' => 'Orderee']);
        $user = $participant->owner;

        $response = $this->actingAs($user)->post('/care/orders', $this->payload($participant, [
            ['product' => 'qr_card', 'quantity' => 2, 'unit_cents' => 1, 'price_cents' => 1, 'line_cents' => 1],
        ], ['total_cents' => 5, 'subtotal_cents' => 5, 'status' => 'paid']));

        $order = Order::query()->sole();
        $response->assertRedirect(route('medixa.orders.show', $order));

        $this->assertSame('awaiting_invoice', $order->status);
        $this->assertSame('invoice', $order->payment_method);
        $this->assertSame(3000, $order->subtotal_cents);
        $this->assertSame(995, $order->shipping_cents);
        $this->assertSame(3995, $order->total_cents);
        $this->assertSame(363, $order->gst_cents);
        $this->assertSame($user->id, $order->user_id);
        $this->assertStringStartsWith('MX-', $order->reference);
        $this->assertDatabaseHas('medixa_order_items', [
            'order_id' => $order->id, 'participant_id' => $participant->id, 'product' => 'qr_card',
            'quantity' => 2, 'unit_cents' => 1500, 'line_cents' => 3000,
        ]);
        $this->assertDatabaseHas('medixa_access_logs', ['participant_id' => $participant->id, 'action' => 'order_placed']);

        Mail::assertSent(OrderConfirmationMail::class, fn ($m) => $m->hasTo($user->email) && $m->order->is($order));
        Mail::assertNotQueued(OrderConfirmationMail::class);

        $this->get(route('medixa.orders.show', $order))->assertOk()
            ->assertSee($order->reference)
            ->assertSee("We'll email an invoice. Pay by bank transfer within 14 days.", false)
            ->assertSee('$39.95')
            ->assertSee('$3.63');

        $this->get('/care/orders')->assertOk()->assertSee($order->reference)->assertSee('Awaiting invoice payment');
    }

    public function test_free_shipping_over_threshold_on_order(): void
    {
        $participant = $this->participantFor();

        $this->actingAs($participant->owner)->post('/care/orders', $this->payload($participant, [
            ['product' => 'qr_nfc_bundle', 'quantity' => 3],
        ]))->assertRedirect();

        $order = Order::query()->sole();
        $this->assertSame(11700, $order->subtotal_cents);
        $this->assertSame(0, $order->shipping_cents);
        $this->assertSame(11700, $order->total_cents);
        $this->assertSame(1064, $order->gst_cents);
    }

    public function test_create_page_lists_only_managed_participants_and_preselects(): void
    {
        $user = $this->careUser();
        $mine = $this->participantFor($user, ['first_name' => 'Managedone']);
        $other = $this->participantFor(null, ['first_name' => 'Supportonly']);
        $this->grant($user, $other, 2);

        $this->actingAs($user)->get('/care/orders/new?participant='.$mine->id)->assertOk()
            ->assertSee('Managedone')
            ->assertDontSee('Supportonly')
            ->assertSee('value="'.$mine->id.'" selected', false)
            ->assertSee('Place order');
    }

    public function test_cannot_order_for_participant_not_managed(): void
    {
        $user = $this->careUser();
        $supported = $this->participantFor(null);
        $this->grant($user, $supported, 3);
        $stranger = $this->participantFor(null);

        $this->actingAs($user)->post('/care/orders', $this->payload($supported, [['product' => 'qr_card', 'quantity' => 1]]))->assertForbidden();
        $this->actingAs($user)->post('/care/orders', $this->payload($stranger, [['product' => 'qr_card', 'quantity' => 1]]))->assertForbidden();

        $this->assertSame(0, Order::query()->count());
        Mail::assertNothingSent();
    }

    public function test_validation_rejects_bad_product_and_quantity(): void
    {
        $participant = $this->participantFor();

        $this->actingAs($participant->owner)->post('/care/orders', $this->payload($participant, [['product' => 'gold_bar', 'quantity' => 1]]))
            ->assertSessionHasErrors('items.0.product');
        $this->actingAs($participant->owner)->post('/care/orders', $this->payload($participant, [['product' => 'qr_card', 'quantity' => 11]]))
            ->assertSessionHasErrors('items.0.quantity');
        $this->actingAs($participant->owner)->post('/care/orders', ['items' => []])
            ->assertSessionHasErrors(['items', 'ship_name', 'ship_address', 'ship_phone']);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_stripe_mode_redirects_to_checkout_session(): void
    {
        $fake = $this->fakeStripe();
        $participant = $this->participantFor();

        $response = $this->actingAs($participant->owner)->post('/care/orders', $this->payload($participant, [['product' => 'nfc_wristband', 'quantity' => 1]]));

        $order = Order::query()->sole();
        $response->assertRedirect('https://checkout.stripe.test/pay/cs_test_'.$order->id);
        $this->assertSame('pending_payment', $order->status);
        $this->assertSame('stripe', $order->payment_method);
        $this->assertSame('cs_test_'.$order->id, $order->stripe_session_id);
        $this->assertSame([$order->reference], $fake->created);
        Mail::assertSent(OrderConfirmationMail::class);
    }

    public function test_return_with_paid_flag_is_not_trusted(): void
    {
        $this->fakeStripe('unpaid');
        $participant = $this->participantFor();
        $this->actingAs($participant->owner)->post('/care/orders', $this->payload($participant, [['product' => 'qr_card', 'quantity' => 1]]));
        $order = Order::query()->sole();

        $this->get(route('medixa.orders.show', ['order' => $order, 'paid' => 1]))->assertOk()->assertSee('payment is processing');
        $this->assertSame('pending_payment', $order->fresh()->status);

        // Session lookup confirms payment -> marked paid.
        $this->fakeStripe('paid');
        $this->get(route('medixa.orders.show', ['order' => $order, 'paid' => 1]))->assertOk()->assertDontSee('payment is processing');
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_webhook_with_valid_signature_marks_paid_and_is_idempotent(): void
    {
        $this->fakeStripe();
        $participant = $this->participantFor();
        $this->actingAs($participant->owner)->post('/care/orders', $this->payload($participant, [['product' => 'qr_card', 'quantity' => 1]]));
        $order = Order::query()->sole();
        auth()->logout();

        $this->signedWebhook($this->completedEvent($order))->assertOk()->assertJson(['updated' => true]);

        $fresh = $order->fresh();
        $this->assertSame('paid', $fresh->status);
        $this->assertNotNull($fresh->paid_at);
        $this->assertSame('pi_test_123', $fresh->stripe_payment_intent);
        $paidAt = $fresh->paid_at->toIso8601String();

        $this->travel(5)->minutes();
        $this->signedWebhook($this->completedEvent($order))->assertOk()->assertJson(['updated' => false]);
        $this->assertSame($paidAt, $order->fresh()->paid_at->toIso8601String());
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        $this->fakeStripe();
        $participant = $this->participantFor();
        $this->actingAs($participant->owner)->post('/care/orders', $this->payload($participant, [['product' => 'qr_card', 'quantity' => 1]]));
        $order = Order::query()->sole();

        $this->signedWebhook($this->completedEvent($order), 'whsec_wrong')->assertStatus(400);
        $this->call('POST', '/api/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($this->completedEvent($order)))->assertStatus(400);

        $this->assertSame('pending_payment', $order->fresh()->status);
    }

    public function test_webhook_ignores_unpaid_session(): void
    {
        $this->fakeStripe();
        $participant = $this->participantFor();
        $this->actingAs($participant->owner)->post('/care/orders', $this->payload($participant, [['product' => 'qr_card', 'quantity' => 1]]));
        $order = Order::query()->sole();

        $this->signedWebhook($this->completedEvent($order, 'unpaid'))->assertOk();
        $this->assertSame('pending_payment', $order->fresh()->status);
    }

    public function test_order_show_is_403_for_others(): void
    {
        $participant = $this->participantFor();
        $this->actingAs($participant->owner)->post('/care/orders', $this->payload($participant, [['product' => 'qr_card', 'quantity' => 1]]));
        $order = Order::query()->sole();

        $outsider = $this->careUser();
        $this->actingAs($outsider)->get(route('medixa.orders.show', $order))->assertForbidden();
        $this->actingAs($outsider)->post(route('medixa.orders.cancel', $order))->assertForbidden();
        $this->actingAs($outsider)->get('/care/orders')->assertOk()->assertDontSee($order->reference);
        $this->assertSame('awaiting_invoice', $order->fresh()->status);
    }

    public function test_users_cannot_order_or_see_the_owners_orders(): void
    {
        $participant = $this->participantFor();
        $doctor = $this->userWithLevel($participant, 3);

        $this->actingAs($participant->owner)->post('/care/orders', $this->payload($participant, [['product' => 'qr_card', 'quantity' => 1]]))->assertRedirect();
        $order = Order::query()->sole();
        $this->flushSession(); // the "order placed" flash names the reference

        $this->actingAs($doctor)->get('/care/orders')->assertOk()->assertDontSee($order->reference);
        $this->actingAs($doctor)->get(route('medixa.orders.show', $order))->assertForbidden();
        $this->actingAs($doctor)->post('/care/orders', $this->payload($participant, [['product' => 'qr_card', 'quantity' => 1]]))->assertForbidden();
    }

    public function test_owner_can_cancel_unpaid_but_not_paid_order(): void
    {
        $participant = $this->participantFor();
        $user = $participant->owner;
        $this->actingAs($user)->post('/care/orders', $this->payload($participant, [['product' => 'qr_card', 'quantity' => 1]]));
        $order = Order::query()->sole();

        $this->actingAs($user)->post(route('medixa.orders.cancel', $order))->assertRedirect(route('medixa.orders.show', $order));
        $this->assertSame('cancelled', $order->fresh()->status);

        $order->forceFill(['status' => 'paid'])->save();
        $this->actingAs($user)->post(route('medixa.orders.cancel', $order))->assertSessionHasErrors('order');
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_shipped_order_shows_tracking_number(): void
    {
        $participant = $this->participantFor();
        $this->actingAs($participant->owner)->post('/care/orders', $this->payload($participant, [['product' => 'qr_card', 'quantity' => 1]]));
        $order = Order::query()->sole();
        $order->forceFill(['status' => 'shipped', 'shipped_at' => now(), 'tracking_number' => 'AP123456789AU'])->save();

        $this->get(route('medixa.orders.show', $order))->assertOk()->assertSee('AP123456789AU')->assertSee('Shipped');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/care/orders')->assertRedirect('/care/login');
        $this->get('/care/orders/new')->assertRedirect('/care/login');
    }
}
