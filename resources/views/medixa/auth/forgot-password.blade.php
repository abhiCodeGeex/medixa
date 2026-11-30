@extends('medixa.layouts.public')
@section('title', 'Forgot password')
@section('content')
<div class="mx-auth">
    <div class="mx-card">
        <h1 style="margin-top:0">Forgot your password?</h1>
        <p class="mx-muted">Enter your email and we will send you a link to set a new password.</p>
        @if (session('status'))<div class="mx-flash" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="mx-errors">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('medixa.password.email') }}">
            @csrf
            <div class="mx-field"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username"></div>
            <button class="mx-btn mx-btn-primary" type="submit" style="width:100%">Send reset link</button>
        </form>
        <p class="mx-muted" style="text-align:center"><a href="{{ route('medixa.login') }}">Back to log in</a></p>
    </div>
</div>
@endsection
