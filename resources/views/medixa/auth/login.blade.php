@extends('medixa.layouts.public')
@section('title', 'Log in')
@section('content')
<div class="mx-auth">
    <div class="mx-card">
        <h1 style="margin-top:0">Log in</h1>
        @if ($errors->any())<div class="mx-errors">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('medixa.login.submit') }}">
            @csrf
            <div class="mx-field"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username"></div>
            <div class="mx-field"><label for="password">Password</label><input type="password" id="password" name="password" required autocomplete="current-password"></div>
            <div class="mx-field"><label><input type="checkbox" name="remember" value="1"> Remember me</label></div>
            <button class="mx-btn mx-btn-primary" type="submit" style="width:100%">Log in</button>
        </form>
        <p class="mx-muted" style="text-align:center">New to Medixa? <a href="{{ route('medixa.register') }}">Create an account</a></p>
    </div>
</div>
@endsection
