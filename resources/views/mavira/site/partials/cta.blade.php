<section class="mx-sec mv-cta">
    <div class="mx-wrap">
        <div class="mv-band">
            <div>
                <h2>Help participants be safer, more independent and supported</h2>
                <p>Get started with Mavira Health today.</p>
            </div>
            <div class="mx-actions">
                <a class="mx-btn mx-btn-white mx-btn-lg" href="{{ route('mavira.register') }}">Get started</a>
                @if (request()->routeIs('mavira.site.pricing'))
                    <a class="mx-btn mx-btn-ghost mx-btn-lg" href="{{ route('mavira.site.contact') }}">Contact us</a>
                @else
                    <a class="mx-btn mx-btn-ghost mx-btn-lg" href="{{ route('mavira.site.pricing') }}">View pricing</a>
                @endif
            </div>
        </div>
    </div>
</section>
