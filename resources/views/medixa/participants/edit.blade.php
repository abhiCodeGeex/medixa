@extends('medixa.layouts.app')

@section('title', $canManage ? 'Edit details' : 'Photo')
@section('subheading', $participant->full_name)

@section('header_actions')
    <a href="{{ route('medixa.participants.show', $participant) }}" class="mx-btn mx-btn-soft">Back to profile</a>
@endsection

@section('content')
<div class="mx-card" id="photo">
    <h2>Photo</h2>
    <div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap;">
        @include('medixa.participants._avatar', ['participant' => $participant, 'size' => 96])
        <div style="flex:1 1 260px;">
            <p class="mx-muted" style="margin-top:0;">Helps carers and paramedics recognise {{ $participant->first_name }}. Everyone with access to this profile can see it. JPG, PNG or WebP, up to 5 MB.</p>
            <form method="post" action="{{ route('medixa.participants.photo.update', $participant) }}" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                @csrf
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required aria-label="Choose a photo">
                <button type="submit" class="mx-btn mx-btn-primary mx-btn-sm">{{ $participant->photo_path ? 'Replace photo' : 'Upload photo' }}</button>
            </form>
            @if ($participant->photo_path)
                <form method="post" action="{{ route('medixa.participants.photo.destroy', $participant) }}" style="margin-top:10px;"
                      onsubmit="return confirm('Remove this photo?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="mx-btn mx-btn-danger mx-btn-sm">Remove photo</button>
                </form>
            @endif
        </div>
    </div>
</div>

@if ($canManage)
<form method="post" action="{{ route('medixa.participants.update', $participant) }}" class="mx-card">
    @csrf
    @method('PUT')
    @include('medixa.participants._form')
    <button type="submit" class="mx-btn mx-btn-primary">Save details</button>
</form>

<div class="mx-card">
    <h2>Archive participant</h2>
    <p class="mx-muted">Archived profiles disappear from lists and their ID stops working in the care app. The audit trail is kept.</p>
    <form method="post" action="{{ route('medixa.participants.destroy', $participant) }}"
          onsubmit="return confirm('Archive {{ e(addslashes($participant->full_name)) }}?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="mx-btn mx-btn-danger">Archive participant</button>
    </form>
</div>
@endif
@endsection
