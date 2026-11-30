<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('medixa.brand.name') }} — {{ config('medixa.brand.tagline') }}</title>
    <meta name="description" content="Medixa connects authorised carers, support workers, healthcare professionals and families to the participant information they need.">
    <link rel="icon" href="{{ config('medixa.brand.icon') }}" type="image/svg+xml">
    <style>
        :root { --blue: {{ config('medixa.brand.primary') }}; --teal: {{ config('medixa.brand.accent') }}; --navy: {{ config('medixa.brand.navy') }}; --muted: #5f7383; --line: #dbe7f0; --bg: #f2f8fc; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Segoe UI", system-ui, -apple-system, Helvetica, Arial, sans-serif; color: var(--navy); background: #fff; }
        a { color: var(--blue); }
        .wrap { max-width: 1180px; margin: 0 auto; padding: 0 20px; }
        header { border-bottom: 1px solid var(--line); background: #fff; }
        header .wrap { display: flex; align-items: center; justify-content: space-between; height: 76px; }
        header img { height: 44px; display: block; }
        .btn { display: inline-block; border: 0; border-radius: 999px; padding: 12px 26px; font-weight: 700; font-size: 15px; text-decoration: none; cursor: pointer; }
        .btn-primary { background: var(--blue); color: #fff; }
        .btn-ghost { background: #fff; color: var(--blue); border: 1px solid var(--line); }
        .hero { background: var(--bg); padding: 64px 0; }
        .hero .wrap { display: grid; grid-template-columns: 1.3fr 1fr; gap: 48px; align-items: center; }
        h1 { font-size: clamp(34px, 5vw, 56px); line-height: 1.08; margin: 0 0 16px; }
        h1 span { color: var(--blue); display: block; }
        .lead { font-size: 18px; font-weight: 600; margin: 0 0 12px; }
        .sub { color: var(--muted); line-height: 1.6; max-width: 520px; margin: 0 0 28px; }
        .actions { display: flex; gap: 12px; flex-wrap: wrap; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 20px; padding: 28px; box-shadow: 0 10px 30px rgba(24, 62, 85, .06); }
        .card h2 { margin: 0 0 18px; font-size: 22px; }
        label { display: block; font-size: 14px; font-weight: 600; margin: 0 0 6px; }
        input { width: 100%; border: 1px solid var(--line); border-radius: 12px; padding: 12px 14px; font-size: 15px; margin-bottom: 16px; }
        input:focus { outline: 2px solid var(--blue); outline-offset: 1px; }
        .card .btn { width: 100%; }
        .error { display: block; background: #fdecec; color: #a12020; border-radius: 10px; padding: 10px 12px; font-size: 14px; margin-bottom: 12px; }
        .small { font-size: 14px; color: var(--muted); margin-top: 14px; text-align: center; }
        .steps { padding: 56px 0; text-align: center; }
        .steps h2 { font-size: 30px; margin: 0 0 28px; }
        .steps .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; text-align: left; }
        .steps .num { color: var(--blue); font-weight: 700; font-size: 13px; }
        .steps h3 { margin: 6px 0 6px; font-size: 20px; }
        .steps p { margin: 0; color: var(--muted); line-height: 1.5; }
        footer { background: #102c3f; color: #b9cad6; padding: 28px 0; font-size: 14px; }
        footer strong { color: var(--teal); font-size: 20px; display: block; margin-bottom: 6px; }
        @media (max-width: 820px) { .hero .wrap, .steps .grid { grid-template-columns: 1fr; } .hero { padding: 40px 0; } }
    </style>
</head>
<body>
<header>
    <div class="wrap">
        <a href="{{ route('marketing.home') }}" aria-label="{{ config('medixa.brand.name') }} home"><img src="{{ config('medixa.brand.logo') }}" alt="{{ config('medixa.brand.name') }}"></a>
        <a class="btn btn-primary" href="{{ route('medixa.register') }}">Get started</a>
    </div>
</header>

<section class="hero">
    <div class="wrap">
        <div>
            <h1>Trusted information. <span>Healthier lives.</span></h1>
            <p class="lead">Secure participant information for the people who provide care.</p>
            <p class="sub">Medixa connects authorised carers, support workers, healthcare professionals and families to the information they need — when they need it.</p>
            <div class="actions">
                <a class="btn btn-primary" href="{{ route('medixa.register') }}">Create a profile</a>
                <a class="btn btn-ghost" href="#how-it-works">See how it works</a>
            </div>
        </div>

        <div class="card" id="login">
            <h2>Log in</h2>
            @error('form')<span class="error">{{ $message }}</span>@enderror
            @error('email')<span class="error">{{ $message }}</span>@enderror
            @error('password')<span class="error">{{ $message }}</span>@enderror
            <form method="post" action="{{ route('medixa.login.submit') }}">
                @csrf
                <label for="email">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="username">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required autocomplete="current-password">
                <button type="submit" class="btn btn-primary">Log in</button>
            </form>
            <p class="small"><a href="{{ route('medixa.login') }}">Forgot password?</a> · <a href="{{ route('medixa.register') }}">Create an account</a></p>
        </div>
    </div>
</section>

<section class="steps" id="how-it-works">
    <div class="wrap">
        <h2>Simple to access. Powerful for care.</h2>
        <div class="grid">
            <div class="card"><div class="num">01</div><h3>Scan</h3><p>Scan the QR code on an ID card or bracelet.</p></div>
            <div class="card"><div class="num">02</div><h3>Tap</h3><p>Tap an NFC-enabled Medixa bracelet.</p></div>
            <div class="card"><div class="num">03</div><h3>Support</h3><p>See the information appropriate to your role.</p></div>
        </div>
    </div>
</section>

<footer>
    <div class="wrap">
        <strong>{{ config('medixa.brand.name') }}</strong>
        {{ config('medixa.brand.tagline') }}
    </div>
</footer>
</body>
</html>
