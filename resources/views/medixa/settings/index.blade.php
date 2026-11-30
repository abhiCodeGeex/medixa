@extends('medixa.layouts.app')

@section('title', 'Settings')
@section('subheading', 'Your account and access.')

@section('content')
    <div class="mx-grid-2">
        <form method="post" action="{{ route('medixa.settings.profile') }}" class="mx-card">
            @csrf
            @method('PUT')
            <h2>Profile</h2>
            <div class="mx-field">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
            </div>
            <div class="mx-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">
            </div>
            <button type="submit" class="mx-btn mx-btn-primary">Save profile</button>
        </form>

        <form method="post" action="{{ route('medixa.settings.password') }}" class="mx-card">
            @csrf
            @method('PUT')
            <h2>Change password</h2>
            <div class="mx-field">
                <label for="current_password">Current password</label>
                <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="mx-field">
                <label for="password">New password</label>
                <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
            </div>
            <div class="mx-field">
                <label for="password_confirmation">Confirm new password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">
            </div>
            <button type="submit" class="mx-btn mx-btn-primary">Change password</button>
        </form>
    </div>

    @php($twoFactorOn = filled(auth()->user()->app_authentication_secret))
    <div class="mx-card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
        <div>
            <h2 style="margin-bottom:4px">Two-factor authentication
                <span @class(['mx-badge', 'mx-badge-ok' => $twoFactorOn, 'mx-badge-muted' => ! $twoFactorOn])>{{ $twoFactorOn ? 'On' : 'Off' }}</span>
            </h2>
            <p class="mx-muted" style="margin:0">Ask for a code from your phone when you log in. Recommended for everyone who sees health information.</p>
        </div>
        <a class="mx-btn {{ $twoFactorOn ? 'mx-btn-soft' : 'mx-btn-primary' }}" href="{{ route('medixa.settings.two-factor') }}">{{ $twoFactorOn ? 'Manage' : 'Turn on' }}</a>
    </div>

    <div class="mx-card">
        <h2>Your access</h2>
        @if ($access->isEmpty())
            <p class="mx-muted">You don't have access to any participants yet.</p>
        @else
            <table class="mx-table">
                <thead><tr><th>Participant</th><th>Your level</th></tr></thead>
                <tbody>
                    @foreach ($access as $row)
                        <tr>
                            <td>
                                <a href="{{ Route::has('medixa.participants.show') ? route('medixa.participants.show', $row['participant']) : url('/care/participants/'.$row['participant']->id) }}">{{ $row['participant']->full_name }}</a>
                            </td>
                            <td><span class="mx-badge">Level {{ $row['level'] }} · {{ $row['label'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
