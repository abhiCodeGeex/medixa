@extends('mavira.layouts.public')

@section('title', $known ? 'ID not active' : 'ID not found')

@include('mavira.scan.partials.head')

@section('content')
<div class="mx-scan">
    <div class="mx-card mx-scan-alert">
        @if ($known)
            <h1 style="margin-top:0;font-size:22px">This ID is not active</h1>
            <p>This Mavira Health ID card or wristband has been deactivated or replaced.</p>
        @else
            <h1 style="margin-top:0;font-size:22px">ID not found</h1>
            <p>We couldn't find a Mavira Health patient for this code. It may have been replaced.</p>
        @endif
        <p class="mx-muted">In an emergency call 000.</p>
    </div>
</div>
@endsection
