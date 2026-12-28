@extends('mavira.layouts.public')
@section('title', 'Log in')
@section('content')
<div class="mx-auth">
    <div class="mx-card">
        <h1 style="margin-top:0">Log in</h1>
        @if (session('status'))<div class="mx-flash" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div class="mx-errors">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('mavira.login.submit') }}">
            @csrf
            <div class="mx-field"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username"></div>
            <div class="mx-field"><label for="password">Password</label><input type="password" id="password" name="password" required autocomplete="current-password"></div>
            <div class="mx-field" style="display:flex;justify-content:space-between;align-items:center"><label style="margin:0"><input type="checkbox" name="remember" value="1"> Remember me</label><a href="{{ route('mavira.password.request') }}">Forgot password?</a></div>
            <button class="mx-btn mx-btn-primary" type="submit" style="width:100%">Log in</button>
        </form>
        @include('mavira.partials.demo-logins', ['accounts' => [['Owner', 'level4@yopmail.com'], ['Doctor', 'level3@yopmail.com'], ['Carer', 'level2@yopmail.com'], ['Family', 'level1@yopmail.com']]])
        <p class="mx-muted" style="text-align:center">New to Mavira Health? <a href="{{ route('mavira.register') }}">Create an owner account</a></p>
    </div>
</div>
@endsection
