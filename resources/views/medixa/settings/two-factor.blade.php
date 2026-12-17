@extends('medixa.layouts.app')
@section('title', 'Two-factor authentication')
@section('subheading', 'Protect your account with a code from an authenticator app.')
@section('header_actions')
    <a class="mx-btn mx-btn-soft" href="{{ route('medixa.settings') }}">Back to settings</a>
@endsection
@section('content')
    @if ($recoveryCodes)
        <div class="mx-card" style="border-color: var(--mx-blue)">
            <h2>Save your recovery codes</h2>
            <p>Each code works once if you lose your phone. Store them somewhere safe. <strong>They will not be shown again.</strong></p>
            <ul style="background:var(--mx-soft);padding:14px 14px 14px 34px;border-radius:10px;font-family:Consolas,monospace;font-size:15px;line-height:1.8">
                @foreach ($recoveryCodes as $c)<li>{{ $c }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if ($enabled)
        <div class="mx-card">
            <h2>Two-factor is on <span class="mx-badge mx-badge-ok">On</span></h2>
            <p class="mx-muted">You will be asked for a code each time you log in. Recovery codes left: <strong>{{ $remaining }}</strong></p>
        </div>
        <div class="mx-grid-2">
            <form method="post" action="{{ route('medixa.settings.two-factor.recovery') }}" class="mx-card">
                @csrf
                <h2>New recovery codes</h2>
                <div class="mx-field"><label for="rc_password">Current password</label><input type="password" id="rc_password" name="current_password" required autocomplete="current-password"></div>
                <button class="mx-btn mx-btn-soft" type="submit">Make new codes</button>
            </form>
            <form method="post" action="{{ route('medixa.settings.two-factor.disable') }}" class="mx-card" data-confirm="Turn off two-factor authentication?" data-confirm-ok="Turn off">
                @csrf
                @method('DELETE')
                <h2>Turn off two-factor</h2>
                <div class="mx-field"><label for="off_password">Current password</label><input type="password" id="off_password" name="current_password" required autocomplete="current-password"></div>
                <button class="mx-btn mx-btn-danger" type="submit">Turn off</button>
            </form>
        </div>
    @else
        <div class="mx-card">
            <h2>Turn on two-factor <span class="mx-badge mx-badge-muted">Off</span></h2>
            <ol style="line-height:1.8">
                <li>Install an authenticator app (Google Authenticator, Microsoft Authenticator, Authy or 1Password).</li>
                <li>Scan this QR code with the app, or type the setup key.</li>
                <li>Enter the 6-digit code the app shows.</li>
            </ol>
            <div style="display:flex;gap:24px;align-items:center;flex-wrap:wrap">
                <div style="background:#fff;padding:8px;border:1px solid var(--mx-line);border-radius:12px">{!! $qr !!}</div>
                <div>
                    <div class="mx-muted" style="font-size:13px">Setup key</div>
                    <code style="font-size:16px;letter-spacing:1px;word-break:break-all">{{ trim(chunk_split($secret, 4, ' ')) }}</code>
                </div>
            </div>
            <form method="post" action="{{ route('medixa.settings.two-factor.enable') }}" style="margin-top:20px;max-width:320px">
                @csrf
                <div class="mx-field"><label for="code">6-digit code</label><input type="text" id="code" name="code" inputmode="numeric" maxlength="7" autocomplete="one-time-code" required></div>
                <button class="mx-btn mx-btn-primary" type="submit">Turn on</button>
            </form>
        </div>
    @endif
@endsection
