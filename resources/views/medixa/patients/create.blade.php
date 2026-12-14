@extends('medixa.layouts.app')

@section('title', 'Add patient')
@section('subheading', 'You own this patient. Choose which of your users can open it.')

@section('content')
<form method="post" action="{{ route('medixa.patients.store') }}" class="mx-card">
    @csrf
    @include('medixa.patients._form')
    <div style="display:flex; gap:10px;">
        <button type="submit" class="mx-btn mx-btn-primary">Create patient</button>
        <a href="{{ route('medixa.patients.index') }}" class="mx-btn mx-btn-soft">Cancel</a>
    </div>
</form>
@endsection
