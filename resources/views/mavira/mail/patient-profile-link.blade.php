@php($brand = config('mavira.brand.name', 'Mavira Health'))
@php($btn = 'background:'.config('mavira.brand.primary', '#0B52CC').';color:#fff;padding:12px 22px;border-radius:6px;text-decoration:none;')
<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#183E55;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#fff;border-radius:10px;">
    <tr><td style="padding:24px 28px;border-bottom:3px solid {{ config('mavira.brand.accent', '#14B8C4') }};">
        <strong style="font-size:22px;color:{{ config('mavira.brand.primary', '#0B52CC') }};">{{ strtolower($brand) }}</strong>
    </td></tr>
    <tr><td style="padding:24px 28px;font-size:15px;line-height:1.55;">
        <p>Hello{{ $recipientName ? ' '.$recipientName : '' }},</p>
        <p><strong>{{ $senderName }}</strong> has sent you a link to <strong>{{ $patientName }}</strong>'s profile on {{ $brand }}.</p>
        @if ($note !== null && $note !== '')
            <p style="margin:20px 0;padding:12px 16px;background:#f4f7fb;border-left:3px solid {{ config('mavira.brand.accent', '#14B8C4') }};white-space:pre-line;">{{ $note }}</p>
        @endif
        @if ($public)
            <p>This link shows only the information marked Public on the profile. No login is needed.</p>
            <p style="margin:28px 0;"><a href="{{ $url }}" style="{{ $btn }}">View profile</a></p>
        @else
            <p>Log in to {{ $brand }} to see the information you have access to.</p>
            <p style="margin:28px 0;"><a href="{{ $url }}" style="{{ $btn }}">Open profile</a></p>
        @endif
        <p style="font-size:13px;color:#5b7083;word-break:break-all;">{{ $url }}</p>
        <p style="font-size:13px;color:#5b7083;">If you weren't expecting this email, you can ignore it.</p>
    </td></tr>
</table>
</body>
</html>
