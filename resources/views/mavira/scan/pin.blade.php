@extends('mavira.layouts.public')

@section('title', 'Enter PIN')

@include('mavira.scan.partials.head')

@section('content')
<div class="mx-scan">
    <form method="post" action="{{ route('mavira.scan.pin', $token) }}" class="mx-card" style="max-width:420px;margin:0 auto;">
        @csrf
        <h1 style="margin-top:0;font-size:22px">Enter the PIN</h1>
        <p>This Mavira Health ID is protected with a PIN. Enter it to see the patient's health information.</p>

        @if ($errors->any())<div class="mx-errors" role="alert">{{ $errors->first() }}</div>@endif

        <div class="mx-field">
            <label for="pin">PIN</label>
            <input type="password" id="pin" name="pin" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8"
                   autocomplete="off" required autofocus style="font-size:22px;letter-spacing:.3em;text-align:center">
        </div>
        <button type="submit" class="mx-btn mx-btn-primary" style="width:100%">Unlock</button>
        <p class="mx-muted" style="margin-bottom:0"><strong>In an emergency call 000.</strong></p>
    </form>

    <a href="{{ route('mavira.login') }}" class="mx-btn mx-btn-soft mx-scan-login">Log in to see more</a>
</div>
@endsection
