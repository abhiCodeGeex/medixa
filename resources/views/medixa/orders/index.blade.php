@extends('medixa.layouts.app')

@section('title', 'Orders')
@section('subheading', 'QR ID cards and NFC wristbands you or your organisation ordered.')

@section('header_actions')
    <a href="{{ route('medixa.orders.create') }}" class="mx-btn mx-btn-primary">New order</a>
@endsection

@section('content')
<div class="mx-card">
    @if ($orders->isEmpty())
        <p class="mx-muted">No orders yet. Order a printed QR ID card or an NFC wristband for a participant you manage.</p>
        <a href="{{ route('medixa.orders.create') }}" class="mx-btn mx-btn-primary">Order card / wristband</a>
    @else
        <div style="overflow-x:auto">
        <table class="mx-table">
            <thead>
                <tr><th>Reference</th><th>Placed</th><th>Items</th><th>Total</th><th>Status</th><th>Ordered by</th></tr>
            </thead>
            <tbody>
            @foreach ($orders as $order)
                @php($badge = ['paid' => 'mx-badge-ok', 'in_production' => 'mx-badge-ok', 'shipped' => 'mx-badge-ok', 'pending_payment' => 'mx-badge-warn', 'awaiting_invoice' => 'mx-badge-warn'][$order->status] ?? 'mx-badge-muted')
                <tr>
                    <td><a href="{{ route('medixa.orders.show', $order) }}">{{ $order->reference }}</a></td>
                    <td>{{ $order->created_at?->format('j M Y') }}</td>
                    <td>
                        @foreach ($order->items as $item)
                            <div>{{ $item->quantity }} x {{ $item->productName() }}@if ($item->participant) <span class="mx-muted">({{ $item->participant->full_name }})</span>@endif</div>
                        @endforeach
                    </td>
                    <td>{{ \App\Models\Medixa\Order::money((int) $order->total_cents) }}</td>
                    <td><span class="mx-badge {{ $badge }}">{{ $order->statusLabel() }}</span></td>
                    <td>{{ $order->user_id === auth()->id() ? 'You' : ($order->user?->name ?? '-') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        {{ $orders->links('medixa.partials.pagination') }}
    @endif
</div>
@endsection
