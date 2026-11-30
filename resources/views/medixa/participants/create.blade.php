@extends('medixa.layouts.app')

@section('title', 'Add participant')
@section('subheading', 'You will be the manager (level '.config('medixa.manage_level').') of this profile.')

@section('content')
<form method="post" action="{{ route('medixa.participants.store') }}" class="mx-card">
    @csrf
    @include('medixa.participants._form')
    <div style="display:flex; gap:10px;">
        <button type="submit" class="mx-btn mx-btn-primary">Create participant</button>
        <a href="{{ route('medixa.participants.index') }}" class="mx-btn mx-btn-soft">Cancel</a>
    </div>
</form>
@endsection
