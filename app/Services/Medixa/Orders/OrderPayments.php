<?php

namespace App\Services\Medixa\Orders;

use App\Models\Medixa\Order;
use Illuminate\Support\Facades\DB;

/** Marks orders paid (from the Stripe webhook or a confirmed session lookup). Idempotent. */
class OrderPayments
{
    /** @return bool true when this call changed the order to paid */
    public function markPaid(Order $order, ?string $paymentIntent = null): bool
    {
        return DB::transaction(function () use ($order, $paymentIntent): bool {
            /** @var Order $locked */
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($locked->status, ['pending_payment', 'awaiting_invoice', 'cancelled'], true)) {
                return false; // already paid / in production / shipped
            }

            $notes = $locked->notes;
            if ($locked->status === 'cancelled') {
                // Paid after being cancelled (session was still open): keep the money visible to admin.
                $notes = trim(($notes ? $notes."\n" : '').'Payment received after the order was cancelled - review / refund.');
            }

            $locked->forceFill([
                'status' => 'paid',
                'paid_at' => now(),
                'stripe_payment_intent' => $paymentIntent ?: $locked->stripe_payment_intent,
                'notes' => $notes,
            ])->save();

            $order->setRawAttributes($locked->getAttributes(), true);

            return true;
        });
    }
}
