@extends('medixa.layouts.public')

@section('title', 'No access')

@include('medixa.scan.partials.head')

@section('content')
<div class="mx-scan">
    <div class="mx-card mx-scan-alert">
        <h1 style="margin-top:0;font-size:22px">No access</h1>
        <p>You don't have access to this participant. Ask the participant's provider to invite you.</p>
    </div>

    @if ($public)
        <h2 style="margin:24px 0 0">Emergency information &middot; {{ $participant->first_name }} {{ mb_strtoupper(mb_substr((string) $participant->last_name, 0, 1)) }}.</h2>
        @include('medixa.scan.partials.emergency', ['cards' => $cards])
        @include('medixa.scan.partials.alert-carers', ['participant' => $participant])
    @endif
</div>
@endsection
