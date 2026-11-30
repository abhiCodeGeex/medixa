@php($brand = config('medixa.brand.name', 'Medixa'))
@php($money = fn ($c) => \App\Models\Medixa\Order::money((int) $c))
<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#183E55;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#fff;border-radius:10px;">
    <tr><td style="padding:24px 28px;border-bottom:3px solid {{ config('medixa.brand.accent', '#14B8C4') }};">
        <strong style="font-size:22px;color:{{ config('medixa.brand.primary', '#0B52CC') }};">{{ strtolower($brand) }}</strong>
    </td></tr>
    <tr><td style="padding:24px 28px;font-size:15px;line-height:1.55;">
        <p>Hello {{ $order->ship_name }},</p>
        <p>Thanks for your order <strong>{{ $order->reference }}</strong>. Here is what you ordered:</p>

        <table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
            @foreach ($order->items as $item)
                <tr style="border-bottom:1px solid #e6edf3;">
                    <td>{{ $item->quantity }} x {{ $item->productName() }}@if ($item->participant)<br><span style="color:#5b7083;">for {{ $item->participant->full_name }}</span>@endif</td>
                    <td align="right">{{ $money($item->line_cents) }}</td>
                </tr>
            @endforeach
            <tr><td>Subtotal</td><td align="right">{{ $money($order->subtotal_cents) }}</td></tr>
            <tr><td>Shipping</td><td align="right">{{ $order->shipping_cents > 0 ? $money($order->shipping_cents) : 'Free' }}</td></tr>
            <tr><td><strong>Total ({{ $order->currency }})</strong></td><td align="right"><strong>{{ $money($order->total_cents) }}</strong></td></tr>
            <tr><td style="color:#5b7083;">Includes GST</td><td align="right" style="color:#5b7083;">{{ $money($order->gst_cents) }}</td></tr>
        </table>

        @if ($order->payment_method === 'invoice')
            <p style="margin-top:20px;"><strong>Payment:</strong> We'll email an invoice. Pay by bank transfer within 14 days. Please use <strong>{{ $order->reference }}</strong> as the payment reference.</p>
        @else
            <p style="margin-top:20px;"><strong>Payment:</strong> card via Stripe. We'll start production as soon as the payment is confirmed.</p>
        @endif

        <p><strong>Delivering to:</strong><br>{{ $order->ship_name }}<br>{!! nl2br(e($order->ship_address)) !!}<br>{{ $order->ship_phone }}</p>

        <p style="margin:28px 0;"><a href="{{ $url }}" style="background:{{ config('medixa.brand.primary', '#0B52CC') }};color:#fff;padding:12px 22px;border-radius:6px;text-decoration:none;">View order</a></p>
        <p style="font-size:13px;color:#5b7083;word-break:break-all;">{{ $url }}</p>
    </td></tr>
</table>
</body>
</html>
