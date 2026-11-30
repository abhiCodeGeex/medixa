@extends('medixa.layouts.app')

@section('title', 'Order ID card / wristband')
@section('subheading', 'Printed QR ID cards and NFC wristbands for participants you manage. Prices include GST.')

@php
    $money = fn ($c) => \App\Models\Medixa\Order::money((int) $c);
    $rows = old('items');
    if (! is_array($rows) || $rows === []) {
        $rows = [['participant_id' => $preselect ?: ($participants->count() === 1 ? $participants->first()->id : ''), 'product' => array_key_first($products), 'quantity' => 1]];
    }
@endphp

@push('styles')
<style>
    .mx-order-row { display: grid; grid-template-columns: 2fr 2fr 90px auto; gap: 10px; align-items: end; margin-bottom: 10px; }
    .mx-order-row .mx-field { margin: 0; }
    .mx-order-row [data-remove-row] { min-height: 44px; }
    .mx-product { background: #fff; transition: border-color .15s, box-shadow .15s; }
    .mx-product:hover { border-color: #A9C1D2; box-shadow: 0 4px 14px rgba(16, 44, 63, .06); }
    .mx-summary td { padding: 6px 0; }
    .mx-summary td:last-child { text-align: right; }
    .mx-products { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 18px; }
    .mx-product { border: 1px solid #dbe4ec; border-radius: 10px; padding: 12px 14px; }
    @media (max-width: 700px) { .mx-order-row { grid-template-columns: 1fr 1fr; } }
</style>
@endpush

@section('content')
@if ($participants->isEmpty())
    <div class="mx-card">
        <p class="mx-muted">You can order ID products only for participants you manage (level {{ config('medixa.manage_level', 4) }}). You don't manage any participants yet.</p>
    </div>
@else
<div class="mx-products">
    @foreach ($products as $key => $product)
        <div class="mx-product">
            <strong>{{ $product['name'] }}</strong>
            <div class="mx-muted" style="font-size:14px">{{ $product['description'] ?? '' }}</div>
            <div style="margin-top:6px;font-weight:700">{{ $money($product['price_cents']) }}</div>
        </div>
    @endforeach
</div>

<form method="post" action="{{ route('medixa.orders.store') }}" class="mx-card" id="mx-order-form">
    @csrf
    <h2 style="margin-top:0;font-size:18px">Items</h2>
    <div id="mx-order-rows">
        @foreach ($rows as $i => $row)
            <div class="mx-order-row" data-row>
                <div class="mx-field">
                    <label>Participant</label>
                    <select name="items[{{ $i }}][participant_id]" required data-participant>
                        <option value="">Choose...</option>
                        @foreach ($participants as $p)
                            <option value="{{ $p->id }}" @selected((int) ($row['participant_id'] ?? 0) === $p->id)>{{ $p->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mx-field">
                    <label>Product</label>
                    <select name="items[{{ $i }}][product]" required data-product>
                        @foreach ($products as $key => $product)
                            <option value="{{ $key }}" data-price="{{ (int) $product['price_cents'] }}" @selected(($row['product'] ?? '') === $key)>{{ $product['name'] }} ({{ $money($product['price_cents']) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mx-field">
                    <label>Qty</label>
                    <input type="number" name="items[{{ $i }}][quantity]" min="1" max="10" required value="{{ (int) ($row['quantity'] ?? 1) ?: 1 }}" data-qty>
                </div>
                <button type="button" class="mx-btn mx-btn-soft" data-remove-row aria-label="Remove item">Remove</button>
            </div>
        @endforeach
    </div>
    <button type="button" class="mx-btn mx-btn-soft" id="mx-add-row">Add another item</button>

    <h2 style="font-size:18px;margin-top:24px">Delivery</h2>
    <div class="mx-grid-2">
        <div class="mx-field">
            <label for="ship_name">Name</label>
            <input type="text" id="ship_name" name="ship_name" maxlength="255" required value="{{ old('ship_name', $user->name) }}">
        </div>
        <div class="mx-field">
            <label for="ship_phone">Phone</label>
            <input type="tel" id="ship_phone" name="ship_phone" maxlength="40" required value="{{ old('ship_phone') }}">
        </div>
    </div>
    <div class="mx-field">
        <label for="ship_address">Delivery address</label>
        <textarea id="ship_address" name="ship_address" rows="3" maxlength="1000" required>{{ old('ship_address') }}</textarea>
    </div>
    <div class="mx-field">
        <label for="notes">Notes (optional)</label>
        <textarea id="notes" name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
    </div>

    <h2 style="font-size:18px;margin-top:24px">Summary</h2>
    <table class="mx-summary" style="width:100%;max-width:380px" aria-live="polite">
        <tr><td>Subtotal</td><td id="mx-sum-subtotal">-</td></tr>
        <tr><td>Shipping</td><td id="mx-sum-shipping">-</td></tr>
        <tr><td><strong>Total ({{ config('medixa.currency', 'AUD') }})</strong></td><td><strong id="mx-sum-total">-</strong></td></tr>
        <tr><td class="mx-muted">Includes GST</td><td class="mx-muted" id="mx-sum-gst">-</td></tr>
    </table>
    <p class="mx-muted" style="font-size:14px">Shipping {{ $money($shippingCents) }}@if ($freeFromCents > 0), free on orders of {{ $money($freeFromCents) }} or more @endif. Final prices are confirmed when you place the order.</p>

    @if ($stripeEnabled)
        <p class="mx-muted" style="font-size:14px">You'll be taken to Stripe to pay securely by card.</p>
    @else
        <p class="mx-muted" style="font-size:14px">Payment by invoice: we'll email an invoice. Pay by bank transfer within 14 days.</p>
    @endif

    <div style="display:flex;gap:10px;margin-top:12px">
        <button type="submit" class="mx-btn mx-btn-primary">{{ $stripeEnabled ? 'Continue to payment' : 'Place order' }}</button>
        <a href="{{ route('medixa.orders.index') }}" class="mx-btn mx-btn-soft">Cancel</a>
    </div>
</form>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('mx-order-form');
    if (!form) return;
    var rows = document.getElementById('mx-order-rows');
    var shipping = {{ (int) $shippingCents }}, freeFrom = {{ (int) $freeFromCents }}, gstRate = {{ (float) $gstRate }};
    var fmt = function (c) { return '$' + (c / 100).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); };

    function renumber() {
        rows.querySelectorAll('[data-row]').forEach(function (row, i) {
            row.querySelectorAll('[name]').forEach(function (el) { el.name = el.name.replace(/items\[\d+\]/, 'items[' + i + ']'); });
        });
        var all = rows.querySelectorAll('[data-remove-row]');
        all.forEach(function (b) { b.disabled = all.length === 1; });
    }

    function recalc() {
        var subtotal = 0;
        rows.querySelectorAll('[data-row]').forEach(function (row) {
            var opt = row.querySelector('[data-product]').selectedOptions[0];
            var qty = Math.max(1, Math.min(10, parseInt(row.querySelector('[data-qty]').value, 10) || 1));
            subtotal += (opt ? parseInt(opt.dataset.price, 10) : 0) * qty;
        });
        var ship = subtotal <= 0 ? 0 : (freeFrom > 0 && subtotal >= freeFrom ? 0 : shipping);
        var total = subtotal + ship;
        document.getElementById('mx-sum-subtotal').textContent = fmt(subtotal);
        document.getElementById('mx-sum-shipping').textContent = ship ? fmt(ship) : 'Free';
        document.getElementById('mx-sum-total').textContent = fmt(total);
        document.getElementById('mx-sum-gst').textContent = fmt(Math.round(total * gstRate / (1 + gstRate)));
    }

    document.getElementById('mx-add-row').addEventListener('click', function () {
        var last = rows.querySelector('[data-row]:last-child');
        var copy = last.cloneNode(true);
        copy.querySelector('[data-qty]').value = 1;
        rows.appendChild(copy);
        renumber(); recalc();
    });
    rows.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove-row]');
        if (!btn || rows.querySelectorAll('[data-row]').length === 1) return;
        btn.closest('[data-row]').remove();
        renumber(); recalc();
    });
    rows.addEventListener('input', recalc);
    rows.addEventListener('change', recalc);
    renumber(); recalc();
})();
</script>
@endpush
