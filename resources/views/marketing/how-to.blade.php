@extends('marketing.mkt-page')

@section('title', 'How to — Mavira Health tutorials')
@section('meta_description', 'Video tutorials for creating and managing Mavira Health codes.')

@section('content')
    <section class="mkt__page-hero">
        <div class="mkt__container">
            <span class="mkt__eyebrow">Help centre</span>
            <h1>How to use Mavira Health</h1>
            <p>Short video tutorials. Choose one to watch it here.</p>
        </div>
    </section>

    <section class="mkt__section">
        <div class="mkt__container">
            {{-- Legacy played each tutorial in a popup over the page. These are YouTube embed
                 URLs, which YouTube refuses to play opened on their own in a new tab. --}}
            <div class="mkt__faq">
                @foreach ($tutorials as $tutorial)
                    <article class="mkt__faq-item">
                        <h3>{{ $tutorial['title'] }}</h3>
                        <p><button type="button" class="btn btn-secondary" data-video="{{ $tutorial['url'] }}{{ str_contains($tutorial['url'], '?') ? '&' : '?' }}autoplay=1">Watch the video</button></p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endsection
