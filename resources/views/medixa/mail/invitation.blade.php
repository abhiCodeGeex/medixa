@php($brand = config('medixa.brand.name', 'Medixa'))
@php($btn = 'background:'.config('medixa.brand.primary', '#0B52CC').';color:#fff;padding:12px 22px;border-radius:6px;text-decoration:none;')
<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#183E55;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#fff;border-radius:10px;">
    <tr><td style="padding:24px 28px;border-bottom:3px solid {{ config('medixa.brand.accent', '#14B8C4') }};">
        <strong style="font-size:22px;color:{{ config('medixa.brand.primary', '#0B52CC') }};">{{ strtolower($brand) }}</strong>
    </td></tr>
    <tr><td style="padding:24px 28px;font-size:15px;line-height:1.55;">
        <p>Hello,</p>
        @if ($isTeam)
            @if ($granted)
                <p><strong>{{ $inviterName }}</strong> has added you to <strong>{{ $organisation->name }}</strong> on {{ $brand }} as <strong>{{ $levelLabel }}</strong>.</p>
                <p>You can now open every participant of {{ $organisation->name }} at that level.</p>
                <p style="margin:28px 0;"><a href="{{ $url }}" style="{{ $btn }}">Open {{ $brand }}</a></p>
            @else
                <p><strong>{{ $inviterName }}</strong> has invited you to join <strong>{{ $organisation->name }}</strong> on {{ $brand }} as <strong>{{ $levelLabel }}</strong>.</p>
                <p>Once you join you can open every participant of {{ $organisation->name }} at that level. Use the button below to create an account (or log in) and accept the invitation.</p>
                <p style="margin:28px 0;"><a href="{{ $url }}" style="{{ $btn }}">Accept invitation</a></p>
                <p style="font-size:13px;color:#5b7083;">This invitation expires in 14 days. If you weren't expecting it, you can ignore this email.</p>
            @endif
        @elseif ($granted)
            <p><strong>{{ $inviterName }}</strong> has given you access to <strong>{{ $participant->full_name }}</strong>'s profile on {{ $brand }} as <strong>{{ $levelLabel }}</strong>.</p>
            <p style="margin:28px 0;"><a href="{{ $url }}" style="{{ $btn }}">Open profile</a></p>
        @else
            <p><strong>{{ $inviterName }}</strong> has invited you to <strong>{{ $participant->full_name }}</strong>'s profile on {{ $brand }} as <strong>{{ $levelLabel }}</strong>.</p>
            <p>Use the button below to create an account (or log in) and accept the invitation.</p>
            <p style="margin:28px 0;"><a href="{{ $url }}" style="{{ $btn }}">Accept invitation</a></p>
            <p style="font-size:13px;color:#5b7083;">This invitation expires in 14 days. If you weren't expecting it, you can ignore this email.</p>
        @endif
        <p style="font-size:13px;color:#5b7083;word-break:break-all;">{{ $url }}</p>
    </td></tr>
</table>
</body>
</html>
