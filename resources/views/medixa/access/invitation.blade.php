@extends('medixa.layouts.public')
@section('title', 'Invitation')
@section('content')
<div class="mx-auth">
    <div class="mx-card">
        <h1 style="margin-top:0">{{ $invitation->kind === 'owner' ? 'Set up your owner account' : "You're invited" }}</h1>
        @if ($invitation->kind === 'owner')
            <p>An owner account has been created for <strong>{{ $invitation->email }}</strong> on {{ config('medixa.brand.name') }}.
                As an owner you create your patients and invite the users who look after them.</p>
        @else
            <p><strong>{{ $ownerName ?? 'A care provider' }}</strong> has invited you to {{ config('medixa.brand.name') }}@if ($roleLabel) as <strong>{{ $roleLabel }}</strong>@endif.
                Set your password to see the patients assigned to you.</p>
        @endif
        <p class="mx-muted">Invitation for {{ $invitation->email }} · expires {{ $invitation->expires_at?->format('j M Y') }}</p>

        @if ($otherAccount)
            <div class="mx-errors">You're logged in as {{ $user->email }}, but this invitation is for {{ $invitation->email }}. Log out to accept it.</div>
            <form method="post" action="{{ route('medixa.logout') }}">
                @csrf
                <button type="submit" class="mx-btn mx-btn-soft" style="width:100%">Log out</button>
            </form>
        @else
            @if ($errors->any())<div class="mx-errors"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
            <form method="post" action="{{ route('medixa.invitations.accept', $invitation->token) }}">
                @csrf
                <div class="mx-field"><label for="email">Email</label><input type="email" id="email" value="{{ $invitation->email }}" disabled autocomplete="username"></div>
                <div class="mx-field"><label for="name">Your name</label><input type="text" id="name" name="name" value="{{ old('name', $account->name) }}" required maxlength="255" autocomplete="name"></div>
                <div class="mx-field"><label for="password">Password</label><input type="password" id="password" name="password" required autocomplete="new-password">
                    <small class="mx-muted">At least 8 characters, with letters and numbers.</small></div>
                <div class="mx-field"><label for="password_confirmation">Confirm password</label><input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
                <button type="submit" class="mx-btn mx-btn-primary" style="width:100%">Set password and continue</button>
            </form>
        @endif
    </div>
</div>
@endsection
