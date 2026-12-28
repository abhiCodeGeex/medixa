<?php

namespace App\Http\Controllers\Mavira;

use App\Http\Controllers\Controller;
use App\Models\Mavira\Order;
use App\Services\Mavira\Orders\OrderPayments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

/** POST /api/stripe/webhook - marks orders paid. Signature verified with STRIPE_WEBHOOK_SECRET. */
class StripeWebhookController extends Controller
{
    private const PAID_EVENTS = ['checkout.session.completed', 'checkout.session.async_payment_succeeded'];

    public function __invoke(Request $request, OrderPayments $payments): JsonResponse
    {
        $secret = (string) config('mavira.stripe.webhook_secret');
        if ($secret === '') {
            return response()->json(['error' => 'Webhook not configured'], 400);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
            );
        } catch (SignatureVerificationException|UnexpectedValueException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        if (! in_array($event->type, self::PAID_EVENTS, true)) {
            return response()->json(['received' => true, 'ignored' => $event->type]);
        }

        $session = $event->data->object;
        // async methods complete first with payment_status "unpaid"; wait for async_payment_succeeded.
        if (($session->payment_status ?? null) !== 'paid') {
            return response()->json(['received' => true, 'pending' => true]);
        }

        $orderId = $session->metadata->order_id ?? null;
        $order = $orderId ? Order::query()->find((int) $orderId) : null;
        $order ??= Order::query()->where('reference', (string) ($session->client_reference_id ?? ''))->first();

        if (! $order) {
            Log::warning('Mavira Health Stripe webhook: order not found', ['session' => $session->id ?? null]);

            return response()->json(['received' => true, 'order' => null]);
        }

        if ((int) $order->total_cents !== (int) ($session->amount_total ?? $order->total_cents)) {
            Log::warning('Mavira Health Stripe webhook: amount mismatch', ['order' => $order->reference, 'amount_total' => $session->amount_total ?? null]);
        }

        $intent = $session->payment_intent ?? null;
        $changed = $payments->markPaid($order, is_string($intent) ? $intent : ($intent->id ?? null));

        return response()->json(['received' => true, 'order' => $order->reference, 'updated' => $changed]);
    }
}
