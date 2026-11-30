@extends('medixa.layouts.app')

@php
    $money = fn ($c) => \App\Models\Medixa\Order::money((int) $c);
@endphp

@section('title', 'Order '.$order->reference)
@section('subheading', 'Placed '.$order->created_at?->format('j M Y, g:i a').' - '.$order->statusLabel())

@section('header_actions')
    <a href="{{ route('medixa.orders.index') }}" class="mx-btn mx-btn-soft">All orders</a>
@endsection

@push('styles')
<style>
    .mx-timeline { list-style: none; padding: 0; margin: 0; display: flex; gap: 8px; flex-wrap: wrap; }
    .mx-timeline li { padding: 8px 12px; border-radius: 999px; background: #eef3f8; color: #5b6b78; font-size: 14px; }
    .mx-timeline li.done { background: #e3f6ee; color: #146c43; font-weight: 600; }
    .mx-timeline li.current { outline: 2px solid #0B52CC; }
    .mx-totals td { padding: 4px 0; }
    .mx-totals td:last-child { text-align: right; }
</style>
@endpush

@section('content')
@if ($processing)
    <div class="mx-flash" role="status">Thanks - your payment is processing. This page will show "Paid" once Stripe confirms it (usually within a minute). <a href="{{ route('medixa.orders.show', $order) }}">Refresh</a></div>
@endif

<div class="mx-card">
    <h2 style="margin-top:0;font-size:18px">Status</h2>
    @if ($order->status === 'cancelled')
        <p><span class="mx-badge mx-badge-muted">Cancelled</span></p>
    @else
        @php
            $steps = [
                'placed' => 'Order placed',
                'paid' => 'Paid',
                'in_production' => 'In production',
                'shipped' => 'Shipped',
            ];
            $rank = ['pending_payment' => 0, 'awaiting_invoice' => 0, 'paid' => 1, 'in_production' => 2, 'shipped' => 3][$order->status] ?? 0;
        @endphp
        <ol class="mx-timeline" aria-label="Order progress">
            @foreach (array_values($steps) as $i => $label)
                <li class="{{ $i <= $rank ? 'done' : '' }} {{ $i === $rank ? 'current' : '' }}">
                    {{ $label }}
                    @if ($i === 0) <span class="mx-muted">{{ $order->created_at?->format('j M') }}</span>@endif
                    @if ($i === 1 && $order->paid_at) <span>{{ $order->paid_at->format('j M') }}</span>@endif
                    @if ($i === 3 && $order->shipped_at) <span>{{ $order->shipped_at->format('j M') }}</span>@endif
                </li>
            @endforeach
        </ol>
        <p style="margin-top:12px">Current status: <strong>{{ $order->statusLabel() }}</strong></p>
    @endif

    @if ($order->status === 'shipped' && $order->tracking_number)
        <p>Tracking number: <strong>{{ $order->tracking_number }}</strong></p>
    @endif

    @if ($order->status === 'awaiting_invoice')
        <div class="mx-card" style="background:#f4f7fa;margin-top:12px">
            <strong>Payment by invoice</strong>
            <p style="margin:6px 0 0">We'll email an invoice. Pay by bank transfer within 14 days. Please use <strong>{{ $order->reference }}</strong> as the payment reference.</p>
        </div>
    @elseif ($order->status === 'pending_payment' && ! $processing)
        <p class="mx-muted">This order has not been paid yet.</p>
    @endif

    <div class="mx-row" style="gap:8px;margin-top:12px;flex-wrap:wrap">
        @if ($canPay)
            <form method="post" action="{{ route('medixa.orders.pay', $order) }}">
                @csrf
                <button type="submit" class="mx-btn mx-btn-primary">Pay now</button>
            </form>
        @endif
        @if ($canCancel)
            <form method="post" action="{{ route('medixa.orders.cancel', $order) }}" onsubmit="return confirm('Cancel order {{ $order->reference }}?')">
                @csrf
                <button type="submit" class="mx-btn mx-btn-danger">Cancel order</button>
            </form>
        @endif
    </div>
</div>

<div class="mx-card" style="margin-top:16px">
    <h2 style="margin-top:0;font-size:18px">Items</h2>
    <div style="overflow-x:auto">
    <table class="mx-table">
        <thead><tr><th>Product</th><th>Participant</th><th>Qty</th><th>Unit</th><th>Line</th></tr></thead>
        <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->productName() }}</td>
                <td>{{ $item->participant?->full_name ?? '-' }}</td>
                <td>{{ $item->quantity }}</td>
                <td>{{ $money($item->unit_cents) }}</td>
                <td>{{ $money($item->line_cents) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>

    <table class="mx-totals" style="width:100%;max-width:340px;margin-top:12px;margin-left:auto">
        <tr><td>Subtotal</td><td>{{ $money($order->subtotal_cents) }}</td></tr>
        <tr><td>Shipping</td><td>{{ $order->shipping_cents > 0 ? $money($order->shipping_cents) : 'Free' }}</td></tr>
        <tr><td><strong>Total ({{ $order->currency }})</strong></td><td><strong>{{ $money($order->total_cents) }}</strong></td></tr>
        <tr><td class="mx-muted">Includes GST</td><td class="mx-muted">{{ $money($order->gst_cents) }}</td></tr>
    </table>
</div>

<div class="mx-card" style="margin-top:16px">
    <h2 style="margin-top:0;font-size:18px">Delivery</h2>
    <p style="margin:0">{{ $order->ship_name }}<br>{!! nl2br(e($order->ship_address)) !!}<br>{{ $order->ship_phone }}</p>
    <p class="mx-muted" style="margin-bottom:0">Payment: {{ $order->payment_method === 'stripe' ? 'Card (Stripe)' : 'Invoice / bank transfer' }}@if ($order->paid_at) - paid {{ $order->paid_at->format('j M Y') }}@endif</p>
</div>
@endsection
