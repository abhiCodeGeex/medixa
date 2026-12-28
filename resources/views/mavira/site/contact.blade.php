@extends('mavira.layouts.public')

@section('title', 'Contact us')

@push('styles')
    @include('mavira.site.partials.styles')
@endpush

@section('content')
@include('mavira.site.partials.page-hero', [
    'eyebrow' => 'Contact',
    'title' => 'Contact us',
    'intro' => 'Questions about Mavira Health, or interested in using it with your patients? Send us a message.',
])

<section class="mx-sec">
    <div class="mx-wrap mx-split" style="align-items:start">
        <div class="mx-card" style="margin:0">
            @if (session('status'))
                <div class="mx-flash">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mx-errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            <form method="post" action="{{ route('mavira.site.contact.submit') }}">
                @csrf
                <div class="mx-field">
                    <label for="name">Name</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name">
                </div>
                <div class="mx-field">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email">
                </div>
                <div class="mx-field">
                    <label for="organisation">Organisation <span class="mx-muted">(optional)</span></label>
                    <input type="text" name="organisation" id="organisation" value="{{ old('organisation') }}" maxlength="190" autocomplete="organization">
                </div>
                <div class="mx-field">
                    <label for="message">Message</label>
                    <textarea name="message" id="message" rows="6" required maxlength="5000">{{ old('message') }}</textarea>
                </div>
                <div class="mx-hp" aria-hidden="true">
                    <label for="website">Leave this field empty</label>
                    <input type="text" name="website" id="website" value="" tabindex="-1" autocomplete="off">
                </div>
                <button type="submit" class="mx-btn mx-btn-primary mx-btn-lg">Send message</button>
            </form>
        </div>
        <div>
            <h2>Other ways to reach us</h2>
            <p class="mx-copy">Website: {{ preg_replace('#^https?://#', '', config('mavira.website')) }}</p>
            <p class="mx-copy">Please don't send patient health information through this form.</p>
            <p class="mx-copy">In an emergency, call 000.</p>
        </div>
    </div>
</section>
@endsection
