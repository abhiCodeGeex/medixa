<?php

namespace App\Services\Medixa\Orders;

use App\Models\Medixa\Order;
use Stripe\StripeClient;

/**
 * Thin wrapper around the Stripe API so tests can swap it for a fake
 * ($this->app->instance(StripeCheckout::class, $fake)).
 */
class StripeCheckout
{
    public function isConfigured(): bool
    {
        return filled(config('medixa.stripe.secret'));
    }

    /**
     * Creates a Checkout Session (mode payment) for the order.
     *
     * @return array{id: string, url: string}
     */
    public function createSession(Order $order): array
    {
        $currency = strtolower((string) ($order->currency ?: config('medixa.currency', 'AUD')));
        $lineItems = [];

        foreach ($order->items as $item) {
            $name = $item->productName();
            if ($item->participant) {
                $name .= ' - '.$item->participant->full_name;
            }

            $lineItems[] = [
                'quantity' => (int) $item->quantity,
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => (int) $item->unit_cents,
                    'product_data' => ['name' => $name],
                ],
            ];
        }

        if ((int) $order->shipping_cents > 0) {
            $lineItems[] = [
                'quantity' => 1,
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => (int) $order->shipping_cents,
                    'product_data' => ['name' => 'Shipping'],
                ],
            ];
        }

        $session = $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => $lineItems,
            'client_reference_id' => $order->reference,
            'customer_email' => $order->user?->email,
            'metadata' => ['order_id' => (string) $order->id, 'reference' => $order->reference],
            'payment_intent_data' => ['metadata' => ['order_id' => (string) $order->id, 'reference' => $order->reference]],
            'success_url' => route('medixa.orders.show', ['order' => $order, 'paid' => 1]),
            'cancel_url' => route('medixa.orders.show', $order),
        ]);

        return ['id' => (string) $session->id, 'url' => (string) $session->url];
    }

    /**
     * Looks a session up (used on return from Checkout, never trusting ?paid=1).
     *
     * @return array{payment_status: ?string, payment_intent: ?string}|null
     */
    public function retrieveSession(string $sessionId): ?array
    {
        $session = $this->client()->checkout->sessions->retrieve($sessionId);

        $intent = $session->payment_intent;

        return [
            'payment_status' => $session->payment_status ?? null,
            'payment_intent' => is_string($intent) ? $intent : ($intent->id ?? null),
        ];
    }

    /** Stops an open session being paid (order cancelled). */
    public function expireSession(string $sessionId): void
    {
        $this->client()->checkout->sessions->expire($sessionId);
    }

    protected function client(): StripeClient
    {
        return new StripeClient((string) config('medixa.stripe.secret'));
    }
}
