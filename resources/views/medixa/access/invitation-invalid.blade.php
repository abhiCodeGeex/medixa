@extends('medixa.layouts.public')
@section('title', $heading)
@section('content')
<div class="mx-auth">
    <div class="mx-card">
        <h1 style="margin-top:0">{{ $heading }}</h1>
        <p>{{ $message }}</p>
        @auth
            <a class="mx-btn mx-btn-primary" href="{{ url('/care') }}">Go to my dashboard</a>
        @else
            <a class="mx-btn mx-btn-primary" href="{{ route('medixa.login') }}">Log in</a>
        @endauth
    </div>
</div>
@endsection
