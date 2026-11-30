@extends('medixa.layouts.public')
@section('title', 'Invitation')
@section('content')
<div class="mx-auth">
    <div class="mx-card">
        <h1 style="margin-top:0">You're invited</h1>
        @if ($organisation)
            <p><strong>{{ $invitation->inviter?->name ?? 'A care provider' }}</strong> has invited you to join
                <strong>{{ $organisation->name }}</strong> on {{ config('medixa.brand.name') }}
                as <strong>{{ $levelLabel }}</strong> (level {{ $invitation->level }}).</p>
            <p class="mx-muted">As a team member you can open every participant of {{ $organisation->name }} at that level.</p>
        @else
            <p><strong>{{ $invitation->inviter?->name ?? 'A care provider' }}</strong> has invited you to
                <strong>{{ $participant->full_name }}</strong>'s profile on {{ config('medixa.brand.name') }}
                as <strong>{{ $levelLabel }}</strong> (level {{ $invitation->level }}).</p>
        @endif
        <p class="mx-muted">Invitation for {{ $invitation->email }} · expires {{ $invitation->expires_at?->format('j M Y') }}</p>

        @if (! $user)
            <p>Create an account with <strong>{{ $invitation->email }}</strong>, or log in if you already have one. You'll come back here to accept.</p>
            <a class="mx-btn mx-btn-primary" style="width:100%;text-align:center;box-sizing:border-box" href="{{ route('medixa.register', ['email' => $invitation->email]) }}">Create account</a>
            <p style="text-align:center"><a href="{{ route('medixa.login') }}">Log in</a></p>
        @elseif ($emailMatches)
            <form method="post" action="{{ route('medixa.invitations.accept', $invitation->token) }}">
                @csrf
                <button type="submit" class="mx-btn mx-btn-primary" style="width:100%">Accept invitation</button>
            </form>
        @else
            <div class="mx-errors">You're logged in as {{ $user->email }}, but this invitation was sent to {{ $invitation->email }}. Log out and log in with that email to accept it.</div>
            <form method="post" action="{{ route('medixa.logout') }}">
                @csrf
                <button type="submit" class="mx-btn mx-btn-soft" style="width:100%">Log out</button>
            </form>
        @endif
    </div>
</div>
@endsection
