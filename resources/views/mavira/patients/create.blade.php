@extends('mavira.layouts.app')

@section('title', 'Add patient')
@section('subheading', 'You own this patient. Choose which of your users can open it.')

@section('content')
<form method="post" action="{{ route('mavira.patients.store') }}" class="mx-card">
    @csrf
    @include('mavira.patients._form')
    <div style="display:flex; gap:10px;">
        <button type="submit" class="mx-btn mx-btn-primary">Create patient</button>
        <a href="{{ route('mavira.patients.index') }}" class="mx-btn mx-btn-soft">Cancel</a>
    </div>
</form>
@endsection
