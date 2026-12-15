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
        <h2>Your account</h2>
        <p style="margin-top:0">
            @if ($user->isCareOwner())
                <span class="mx-badge">Owner</span> You own your patients and manage your users.
            @elseif ($user->isCareUser())
                User of <strong>{{ $owner?->name }}</strong>. Your owner decides which patients you can open and your role on each of them.
            @else
                <span class="mx-badge mx-badge-muted">No care access</span>
            @endif
        </p>
        @if ($patients->isEmpty())
            <p class="mx-muted">You don't have access to any patients yet.</p>
        @else
            @php($perms = app(\App\Services\Medixa\SectionPermissions::class))
            <table class="mx-table">
                @if ($user->isCareOwner())
                    {{-- Every patient here is the owner's own, so a role column would only repeat "Owner". --}}
                    <thead><tr><th>Patient</th><th>Patient ID</th><th>Authorised users</th></tr></thead>
                    <tbody>
                        @foreach ($patients as $patient)
                            <tr>
                                <td><a href="{{ route('medixa.patients.show', $patient) }}">{{ $patient->full_name }}</a></td>
                                <td>{{ \App\Http\Controllers\Medixa\PatientProfileController::displayId($patient) }}</td>
                                <td><a href="{{ route('medixa.patients.show', $patient) }}#access">{{ $patient->users_count }} {{ Str::plural('user', $patient->users_count) }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                @else
                    <thead><tr><th>Patient</th><th>Your role</th></tr></thead>
                    <tbody>
                        @foreach ($patients as $patient)
                            <tr>
                                <td><a href="{{ route('medixa.patients.show', $patient) }}">{{ $patient->full_name }}</a></td>
                                <td><span class="mx-badge">{{ \App\Services\Medixa\SectionPermissions::roleLabel($perms->roleFor($user, $patient)) }}</span>@if ($perms->canEditProfile($user, $patient)) <span class="mx-badge mx-badge-ok">Edit Profile</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                @endif
            </table>
        @endif
    </div>
@endsection
