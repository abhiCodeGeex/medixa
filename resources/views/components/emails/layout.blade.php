{{-- Customer-facing mail (form submissions) carries the customer's logo only: no link back to
     Medixa on the logo and no Medixa footer. Legacy's client_mail_for_formbuilder_answer()
     had neither; the system mails (welcome, reminders) keep both. --}}
@props(['title' => 'Medixa', 'division' => 'NWIT Services', 'font' => 'calibri', 'logo' => null, 'logoLink' => true, 'footer' => true])
@php($base = rtrim(config('scanlink.portal_url'), '/').'/')
<html>
<head>
<title>{{ $title }}</title>
</head>
<body style="font-family:{{ $font }};">
<p>@if ($logoLink)<a href="{{ $base }}">@endif<img src="{{ $logo ?: $base.'images/email-logo.png' }}" alt="logo" style="max-height:90px;max-width:260px;height:auto;" />@if ($logoLink)</a>@endif</p>
<hr/>
{{ $slot }}
@if ($footer)
<p><a href="{{ $base }}">Medixa</a></p>
<p style="text-align:center;font-size:11px;">Medixa is a division of {{ $division }} ABN 12 838 792 695</p>
@endif
</body>
</html>
