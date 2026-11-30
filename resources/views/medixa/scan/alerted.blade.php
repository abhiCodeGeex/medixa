@extends('medixa.layouts.public')

@section('title', 'Carers alerted')

@include('medixa.scan.partials.head')

@section('content')
<div class="mx-scan">
    <div class="mx-card mx-scan-alert">
        @if ($recent)
            <h1 style="margin-top:0">Carers were already alerted</h1>
            <p>An alert for {{ $participant->first_name }} was sent in the last {{ $minutes }} minutes, so the carers have already been told. Please try again later if you still need them.</p>
        @else
            <h1 style="margin-top:0">Carers have been alerted</h1>
            <p>{{ $participant->first_name }}'s family and support team have been sent an urgent alert. Thank you for helping.</p>
        @endif
        <p><strong>In an emergency call 000.</strong></p>
    </div>
    <a href="{{ route('medixa.scan.show', $participant->scan_token) }}" class="mx-btn mx-btn-soft mx-scan-login">Back to emergency information</a>
</div>
@endsection
