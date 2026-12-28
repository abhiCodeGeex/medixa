@php($errors = $errors ?? new \Illuminate\Support\ViewErrorBag)
{{-- The register page has its own #email / #password fields, so it prefixes the modal's ids. --}}
@php($idp = $loginIdPrefix ?? '')
{{-- Auto-open on a failed sign-in, except on the VOCC page: that screen has its own form and
     its own endpoint, and popping the client modal over it would put the card holder straight
     back on the login they were moved off. There the errors render inline instead. --}}
<div class="mkt__overlay" id="mkt-login" role="dialog" aria-modal="true" aria-labelledby="mkt-login-title" @if ($errors->any() && ! request()->routeIs('marketing.voclogin') && ! request()->is('portal/*')) data-open="true" @endif>
    <div class="mkt__modal">
        <button type="button" class="mkt__modal-close" data-close aria-label="Close login">&times;</button>
        <h2 id="mkt-login-title">Log in to Mavira Health</h2>
        {{-- Session-expiry and other non-field errors. Without this the CSRF redirect
             reopened the modal with no explanation at all. --}}
        @error('form')<span class="mkt__login-error">{{ $message }}</span>@enderror
        @error('email')<span class="mkt__login-error">{{ $message }}</span>@enderror
        @error('password')<span class="mkt__login-error">{{ $message }}</span>@enderror
        <form id="signin" method="post" action="{{ route('marketing.portal-login') }}">
            @csrf
            <div class="mkt__login-field">
                <label for="{{ $idp }}email">Email</label>
                <input type="email" name="email" id="{{ $idp }}email" value="{{ old('email') }}" required autocomplete="username">
            </div>
            <div class="mkt__login-field">
                <label for="{{ $idp }}password">Password</label>
                <input type="password" name="password" id="{{ $idp }}password" required autocomplete="current-password">
            </div>
            <div class="mkt__login-row">
                <a class="mkt__forgot" href="{{ url('/portal/password-reset/request') }}">Forgot your password?</a>
                <button type="submit" class="btn btn-primary">Log in</button>
            </div>
        </form>
    </div>
</div>

@include('marketing.partials.password-expired-modal')

<div class="mkt__overlay" id="mkt-video" role="dialog" aria-modal="true" aria-label="Video player">
    <div class="mkt__modal mkt__modal--video">
        <button type="button" class="mkt__modal-close" data-close aria-label="Close video">&times;</button>
        <div class="mkt__video-frame" id="mkt-video-frame"></div>
    </div>
</div>

<script>
    (function () {
        var body = document.body;
        function openOverlay(el) { if (el) { el.setAttribute('data-open', 'true'); body.style.overflow = 'hidden'; } }
        function closeOverlay(el) { if (el) { el.removeAttribute('data-open'); body.style.overflow = ''; } }
        var login = document.getElementById('mkt-login');
        var video = document.getElementById('mkt-video');
        var videoFrame = document.getElementById('mkt-video-frame');
        var burger = document.querySelector('[data-toggle-nav]');
        var mobileNav = document.getElementById('mkt-mobile-nav');
        if (burger && mobileNav) {
            burger.addEventListener('click', function () {
                var open = mobileNav.getAttribute('data-open') === 'true';
                mobileNav.setAttribute('data-open', open ? 'false' : 'true');
                burger.setAttribute('aria-expanded', open ? 'false' : 'true');
            });
        }
        document.querySelectorAll('[data-open-login]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (mobileNav) { mobileNav.setAttribute('data-open', 'false'); }
                openOverlay(login);
                var email = document.getElementById(@js($idp.'email'));
                if (email) { setTimeout(function () { email.focus(); }, 50); }
            });
        });
        document.querySelectorAll('[data-video]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.preventDefault();
                var url = el.getAttribute('data-video');
                if (!url) { return; }
                videoFrame.innerHTML = '<iframe src="' + url + '" title="Video" allow="autoplay; fullscreen" allowfullscreen></iframe>';
                openOverlay(video);
            });
        });
        document.querySelectorAll('.mkt__overlay').forEach(function (ov) {
            ov.addEventListener('click', function (e) {
                if (e.target === ov || e.target.closest('[data-close]')) {
                    closeOverlay(ov);
                    if (ov === video) { videoFrame.innerHTML = ''; }
                }
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeOverlay(login);
                if (video.getAttribute('data-open')) { closeOverlay(video); videoFrame.innerHTML = ''; }
            }
        });
        if (window.location.hash === '#login' || (login && login.getAttribute('data-open'))) { openOverlay(login); }
    })();
</script>
