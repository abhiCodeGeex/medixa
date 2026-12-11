@extends('medixa.layouts.public')
@section('title', 'Create an owner account')
@section('content')
<div class="mx-auth">
    <div class="mx-card">
        <h1 style="margin-top:0">Create an owner account</h1>
        <p class="mx-muted" style="margin-top:-6px">For families and providers: add your patients and invite the family members, carers and doctors who look after them. Invited users don't sign up here: they use the link in their invitation email.</p>
        @if ($errors->any())<div class="mx-errors"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('medixa.register.submit') }}">
            @csrf
            <div class="mx-field"><label for="name">Full name</label><input type="text" id="name" name="name" value="{{ old('name') }}" required autocomplete="name"></div>
            <div class="mx-field"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username"></div>
            <div class="mx-field"><label for="password">Password</label><input type="password" id="password" name="password" required autocomplete="new-password"></div>
            <div class="mx-field"><label for="password_confirmation">Confirm password</label><input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
            <button class="mx-btn mx-btn-primary" type="submit" style="width:100%">Create owner account</button>
        </form>
        <p class="mx-muted" style="text-align:center">Already have an account? <a href="{{ route('medixa.login') }}">Log in</a></p>
    </div>
</div>
@endsection
