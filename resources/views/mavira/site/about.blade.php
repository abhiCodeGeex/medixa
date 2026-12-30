@extends('mavira.layouts.public')

@section('title', 'About')

@push('styles')
    @include('mavira.site.partials.styles')
@endpush

@section('content')
@include('mavira.site.partials.page-hero', [
    'eyebrow' => 'About',
    'title' => 'About Mavira Health',
    'intro' => 'Keeping everyone informed: participants, families, carers and health professionals.',
])

<section class="mx-sec">
    <div class="mx-wrap mx-split">
        <div>
            <h2>Why it exists</h2>
            <p class="mx-copy">The people who support someone often change from day to day, and the important details can end up spread across paper folders, messages and memory. Mavira Health keeps them in one secure profile that the right people can open when they need it.</p>
            <p class="mx-copy">A QR code or NFC product links the participant to that profile. The account owner decides what anyone can see by scanning, and what only authorised people can see after logging in.</p>
        </div>
        <div class="mv-box">
            <h3 style="margin-top:0">What matters to us</h3>
            <ul class="mv-checks">
                @foreach (['The participant comes first', 'You control what is shared', 'Information stays current', 'Simple enough to use in a hurry'] as $item)
                    <li>@include('mavira.site.partials.icon', ['name' => 'check']) {{ $item }}</li>
                @endforeach
            </ul>
            <div class="mx-actions"><a class="mx-btn mx-btn-primary" href="{{ route('mavira.site.contact') }}">Contact us</a></div>
        </div>
    </div>
</section>

@include('mavira.site.partials.cta')
@endsection
