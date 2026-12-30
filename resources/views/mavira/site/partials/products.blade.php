{{-- The ID products (config mavira.site_products). --}}
<div class="mv-grid-3">
    @foreach (config('mavira.site_products') as [$title, $text, $picture, $icon])
        <article class="mv-product">
            <img src="/images/mavira/site/{{ $picture }}.webp" alt="{{ $title }}" loading="lazy">
            <h3>@include('mavira.site.partials.icon', ['name' => $icon]) {{ $title }}</h3>
            <p>{{ $text }}</p>
        </article>
    @endforeach
</div>
