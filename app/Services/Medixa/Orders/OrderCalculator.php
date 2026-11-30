<?php

namespace App\Services\Medixa\Orders;

use InvalidArgumentException;

/**
 * Prices an order from config('medixa.products') - never from the request.
 * Prices are GST-inclusive: GST = total * rate / (1 + rate) (1/11 of the total at 10%).
 */
class OrderCalculator
{
    /** @return array<string, array{name: string, description?: string, price_cents: int, id_type?: string}> */
    public function products(): array
    {
        return (array) config('medixa.products', []);
    }

    /**
     * @param  array<int, array{product: string, quantity: int|string, participant_id?: int|string|null}>  $lines
     * @return array{lines: array<int, array{participant_id: ?int, product: string, quantity: int, unit_cents: int, line_cents: int}>, subtotal_cents: int, shipping_cents: int, gst_cents: int, total_cents: int, currency: string}
     */
    public function calculate(array $lines): array
    {
        $products = $this->products();
        $priced = [];
        $subtotal = 0;

        foreach ($lines as $line) {
            $key = (string) ($line['product'] ?? '');
            if (! isset($products[$key])) {
                throw new InvalidArgumentException('Unknown product: '.$key);
            }

            $quantity = max(1, (int) ($line['quantity'] ?? 1));
            $unit = (int) $products[$key]['price_cents'];
            $lineCents = $unit * $quantity;
            $subtotal += $lineCents;

            $priced[] = [
                'participant_id' => isset($line['participant_id']) ? (int) $line['participant_id'] : null,
                'product' => $key,
                'quantity' => $quantity,
                'unit_cents' => $unit,
                'line_cents' => $lineCents,
            ];
        }

        $shipping = $this->shippingFor($subtotal);
        $total = $subtotal + $shipping;

        return [
            'lines' => $priced,
            'subtotal_cents' => $subtotal,
            'shipping_cents' => $shipping,
            'gst_cents' => $this->gstIncluded($total),
            'total_cents' => $total,
            'currency' => (string) config('medixa.currency', 'AUD'),
        ];
    }

    public function shippingFor(int $subtotalCents): int
    {
        if ($subtotalCents <= 0) {
            return 0;
        }

        $freeFrom = (int) config('medixa.free_shipping_from_cents', 0);

        return $freeFrom > 0 && $subtotalCents >= $freeFrom ? 0 : (int) config('medixa.shipping_cents', 0);
    }

    public function gstIncluded(int $totalCents): int
    {
        $rate = (float) config('medixa.gst_rate', 0.10);

        return $rate > 0 ? (int) round($totalCents * $rate / (1 + $rate)) : 0;
    }
}
