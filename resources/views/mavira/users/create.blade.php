@extends('mavira.layouts.app')

@section('title', 'New user')
@section('subheading', 'We email them an invitation to set their password (valid 14 days). You can assign patients straight away.')

@section('header_actions')
    <a href="{{ route('mavira.users.index') }}" class="mx-btn mx-btn-soft">Back to users</a>
@endsection

@section('content')
<form method="post" action="{{ route('mavira.users.store') }}" class="mx-card">
    @csrf
    @include('mavira.users._form', ['isNew' => true])
    <button type="submit" class="mx-btn mx-btn-primary">Create user and send invitation</button>
</form>
@endsection
