@extends('mavira.layouts.public')
@section('title', 'Two-factor check')
@section('content')
<div class="mx-auth">
    <div class="mx-card">
        <h1 style="margin-top:0">Enter your code</h1>
        <p class="mx-muted">Open your authenticator app and enter the 6-digit code for Mavira Health.</p>
        @if ($errors->any())<div class="mx-errors">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('mavira.two-factor.verify') }}">
            @csrf
            <div class="mx-field">
                <label for="code">Authentication code</label>
                <input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" autofocus>
            </div>
            <button class="mx-btn mx-btn-primary" type="submit" style="width:100%">Verify</button>
        </form>
        <details style="margin-top:18px">
            <summary class="mx-muted" style="cursor:pointer">Lost your phone? Use a recovery code</summary>
            <form method="post" action="{{ route('mavira.two-factor.verify') }}" style="margin-top:12px">
                @csrf
                <div class="mx-field"><label for="recovery_code">Recovery code</label><input type="text" id="recovery_code" name="recovery_code" autocomplete="off"></div>
                <button class="mx-btn mx-btn-soft" type="submit" style="width:100%">Use recovery code</button>
            </form>
        </details>
        <p class="mx-muted" style="text-align:center"><a href="{{ route('mavira.login') }}">Back to log in</a></p>
    </div>
</div>
@endsection
