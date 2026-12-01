@extends('medixa.layouts.public')

@section('title', 'Participant ID')

@include('medixa.scan.partials.head')

@section('content')
<div class="mx-scan">
    @if ($public)
        <div class="mx-scan-head">
            @if ($participant->photo_path)
                <div class="mx-scan-photo" style="overflow:hidden;">
                    <img src="{{ route('medixa.scan.photo', $participant->scan_token) }}" alt="Photo of {{ $participant->first_name }}" style="width:100%;height:100%;object-fit:cover;display:block;">
                </div>
            @else
                <div class="mx-scan-photo" aria-hidden="true">{{ mb_strtoupper(mb_substr($participant->first_name, 0, 1)) }}</div>
            @endif
            <div>
                <h1>{{ $participant->first_name }} {{ mb_strtoupper(mb_substr((string) $participant->last_name, 0, 1)) }}.</h1>
                <div class="mx-muted">Medixa participant ID</div>
            </div>
        </div>

        @include('medixa.scan.partials.alert-carers', ['participant' => $participant])

        <h2 style="margin:0">Important health information</h2>
        @include('medixa.scan.partials.emergency', ['cards' => $cards])
        <p class="mx-muted">In an emergency call 000. Authorised carers and professionals can log in to see the full profile.</p>
    @else
        <div class="mx-card">
            <h1 style="margin-top:0">Medixa participant ID</h1>
            <p>This ID belongs to a Medixa participant. Log in to see their information.</p>
        </div>
    @endif

    <a href="{{ route('medixa.login') }}" class="mx-btn mx-btn-primary mx-scan-login">Log in to see more</a>
</div>
@endsection
