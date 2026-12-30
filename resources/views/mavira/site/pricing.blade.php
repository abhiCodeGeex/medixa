@extends('mavira.layouts.public')

@section('title', 'Pricing')
@section('description', 'Annual Mavira Health plans, priced per participant: Essential, Care Plus and Care Complete.')

@push('styles')
    @include('mavira.site.partials.styles')
@endpush

@section('content')
@include('mavira.site.partials.page-hero', [
    'eyebrow' => 'Pricing',
    'title' => 'Annual subscription pricing',
    'intro' => 'Choose the level of support that suits each participant. One price per participant, per year.',
])

<section class="mx-sec">
    <div class="mx-wrap">
        <div class="mv-plans">
            @foreach ($plans as $plan)
                @php($main = $plan['recommended'] ?? false)
                <article @class(['mv-plan', 'is-main' => $main])>
                    @if ($main)<span class="mv-plan-flag">Recommended</span>@endif
                    <h2>{{ $plan['name'] }}</h2>
                    <p>{{ $plan['summary'] }}</p>
                    <div class="mv-price"><strong>${{ $plan['price'] }}</strong> per participant / year</div>
                    <h3>{{ $plan['includes'] ?? 'What you get' }}</h3>
                    <ul class="mv-checks">
                        @foreach ($plan['features'] as $feature)
                            <li>@include('mavira.site.partials.icon', ['name' => 'check']) {{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a @class(['mx-btn mx-btn-lg', 'mx-btn-primary' => $main, 'mx-btn-outline' => ! $main]) href="{{ route('mavira.register') }}" aria-label="Get started with {{ $plan['name'] }}">Get started</a>
                </article>
            @endforeach
        </div>
        <p class="mx-copy" style="text-align:center;margin:30px auto 0">Prices are in Australian dollars. No payment is taken when you create an account. Supporting several participants, or not sure which plan fits? <a href="{{ route('mavira.site.contact') }}">Contact us</a>.</p>
    </div>
</section>

@include('mavira.site.partials.cta')
@endsection
