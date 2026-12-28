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
        <p>Hello {{ $account->name }},</p>
        @if ($isOwner)
            @if ($existing)
                <p>Your {{ $brand }} account ({{ $account->email }}) is now an <strong>owner account</strong>. You can create patients and invite your own users.</p>
                <p style="margin:28px 0;"><a href="{{ $url }}" style="{{ $btn }}">Log in to {{ $brand }}</a></p>
            @else
                <p>An owner account has been created for you on {{ $brand }}. As an owner you create and manage your own patients and invite the users (family, carers, doctors) who look after them.</p>
                <p>Use the button below to set your password.</p>
                <p style="margin:28px 0;"><a href="{{ $url }}" style="{{ $btn }}">Set my password</a></p>
                <p style="font-size:13px;color:#5b7083;">This link expires in {{ $days }} days. If you weren't expecting it, you can ignore this email.</p>
            @endif
        @else
            @if ($existing)
                <p><strong>{{ $inviterName }}</strong> has added you as a user on {{ $brand }}@if ($roleLabel) with the role <strong>{{ $roleLabel }}</strong>@endif. Log in with your existing password to see the patients assigned to you.</p>
                <p style="margin:28px 0;"><a href="{{ $url }}" style="{{ $btn }}">Log in to {{ $brand }}</a></p>
            @else
                <p><strong>{{ $inviterName }}</strong> has invited you to {{ $brand }}@if ($roleLabel) as <strong>{{ $roleLabel }}</strong>@endif{{ $canEdit ? ' (you can update the information you see)' : '' }}.</p>
                <p>Use the button below to set your password. You will then see the patients assigned to you.</p>
                <p style="margin:28px 0;"><a href="{{ $url }}" style="{{ $btn }}">Accept invitation</a></p>
                <p style="font-size:13px;color:#5b7083;">This invitation expires in {{ $days }} days. If you weren't expecting it, you can ignore this email.</p>
            @endif
        @endif
        <p style="font-size:13px;color:#5b7083;word-break:break-all;">{{ $url }}</p>
    </td></tr>
</table>
</body>
</html>
