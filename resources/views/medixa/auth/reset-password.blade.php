@extends('medixa.layouts.public')
@section('title', 'Set a new password')
@section('content')
<div class="mx-auth">
    <div class="mx-card">
        <h1 style="margin-top:0">Set a new password</h1>
        @if ($errors->any())<div class="mx-errors"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('medixa.password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mx-field"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username"></div>
            <div class="mx-field"><label for="password">New password</label><input type="password" id="password" name="password" required autocomplete="new-password"></div>
            <div class="mx-field"><label for="password_confirmation">Confirm new password</label><input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
            <p class="mx-muted" style="font-size:13px">At least 8 characters, with letters and numbers.</p>
            <button class="mx-btn mx-btn-primary" type="submit" style="width:100%">Reset password</button>
        </form>
    </div>
</div>
@endsection
