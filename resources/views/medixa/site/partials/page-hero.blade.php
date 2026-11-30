{{-- Page header band: @include('medixa.site.partials.page-hero', ['eyebrow' => ..., 'title' => ..., 'intro' => ...]) --}}
<section class="mx-page-hero">
    <div class="mx-wrap">
        @isset($eyebrow)<span class="mx-eyebrow">{{ $eyebrow }}</span>@endisset
        <h1>{{ $title }}</h1>
        @isset($intro)<p>{{ $intro }}</p>@endisset
    </div>
</section>
