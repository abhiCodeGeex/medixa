@extends('medixa.layouts.app')

@section('title', 'Edit details')
@section('subheading', $patient->full_name)

@section('header_actions')
    <a href="{{ route('medixa.patients.show', $patient) }}" class="mx-btn mx-btn-soft">Back to patient</a>
@endsection

@section('content')
<div class="mx-card" id="photo">
    <h2>Photo</h2>
    <div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap;">
        @include('medixa.patients._avatar', ['patient' => $patient, 'size' => 96])
        <div style="flex:1 1 260px;">
            <p class="mx-muted" style="margin-top:0;">Helps carers and paramedics recognise {{ $patient->first_name }}. Everyone with access to this patient can see it. JPG, PNG or WebP, up to 5 MB.</p>
            <form method="post" action="{{ route('medixa.patients.photo.update', $patient) }}" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                @csrf
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required aria-label="Choose a photo">
                <button type="submit" class="mx-btn mx-btn-primary mx-btn-sm">{{ $patient->photo_path ? 'Replace photo' : 'Upload photo' }}</button>
            </form>
            @if ($patient->photo_path)
                <form method="post" action="{{ route('medixa.patients.photo.destroy', $patient) }}" style="margin-top:10px;"
                      onsubmit="return confirm('Remove this photo?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="mx-btn mx-btn-danger mx-btn-sm">Remove photo</button>
                </form>
            @endif
        </div>
    </div>
</div>

<form method="post" action="{{ route('medixa.patients.update', $patient) }}" class="mx-card">
    @csrf
    @method('PUT')
    @include('medixa.patients._form')
    <button type="submit" class="mx-btn mx-btn-primary">Save details</button>
</form>

<div class="mx-card">
    <h2>Archive patient</h2>
    <p class="mx-muted">Archived profiles disappear from lists and their ID stops working in the care app. The audit trail is kept.</p>
    <form method="post" action="{{ route('medixa.patients.destroy', $patient) }}"
          onsubmit="return confirm('Archive {{ e(addslashes($patient->full_name)) }}?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="mx-btn mx-btn-danger">Archive patient</button>
    </form>
</div>
@endsection
