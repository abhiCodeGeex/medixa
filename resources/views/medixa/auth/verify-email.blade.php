@extends('medixa.layouts.public')
@section('title', 'Confirm your email')
@section('content')
<div class="mx-auth">
    <div class="mx-card">
        <h1 style="margin-top:0">Confirm your email</h1>
        <p>We sent a link to <strong>{{ auth()->user()->email }}</strong>. Open it to finish setting up your account.</p>
        <p class="mx-muted">Can't find it? Check your spam folder, or send a new link.</p>
        @if (session('status'))<div class="mx-flash" role="status">{{ session('status') }}</div>@endif
        @if (app()->environment('local') && config('mail.default') === 'smtp' && config('mail.mailers.smtp.host') === 'mailpit')
            <div class="mx-flash" style="background:#FEF3DC;color:#8A5A12">
                Local development: emails are not delivered to real inboxes. Open
                <a href="http://localhost:8126" target="_blank" rel="noopener">Mailpit (localhost:8126)</a> to see this email.
            </div>
        @endif
        <form method="post" action="{{ route('medixa.verification.send') }}">
            @csrf
            <button class="mx-btn mx-btn-primary" type="submit" style="width:100%">Send a new link</button>
        </form>
        <form method="post" action="{{ route('medixa.logout') }}" style="text-align:center;margin-top:14px">
            @csrf
            <button class="mx-link-btn" type="submit" style="color:var(--mx-blue)">Log out</button>
        </form>
    </div>
</div>
@endsection
