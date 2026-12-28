{{-- Branded error page for every part of the site (care app, public pages, admin). Standalone: no auth, DB or session needed. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('mavira.brand.name', 'Mavira Health') }}</title>
    <link rel="icon" href="{{ config('mavira.brand.icon') }}" type="image/svg+xml">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px 16px;
            font-family: "Segoe UI", system-ui, -apple-system, Helvetica, Arial, sans-serif; color: #102C3F;
            background: radial-gradient(1200px 500px at 50% -10%, #E6F3FA 0%, #F5F9FC 60%); line-height: 1.5; -webkit-font-smoothing: antialiased; }
        .card { width: 100%; max-width: 480px; background: #fff; border: 1px solid #D9E6EF; border-radius: 20px; padding: 36px 32px;
            text-align: center; box-shadow: 0 10px 30px rgba(16, 44, 63, .08); }
        .logo { height: 40px; display: block; margin: 0 auto 24px; }
        .code { display: inline-block; font-size: 13px; font-weight: 800; letter-spacing: .08em; color: #0B52CC; background: #E6F3FA; padding: 4px 12px; border-radius: 999px; }
        h1 { font-size: 24px; line-height: 1.25; margin: 14px 0 8px; letter-spacing: -.01em; }
        p { color: #5F7383; margin: 0 0 24px; }
        .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: 10px 22px; border-radius: 999px;
            font-weight: 700; font-size: 14px; text-decoration: none; transition: background .15s; }
        .btn-primary { background: #0B52CC; color: #fff; }
        .btn-primary:hover { background: #0A44A8; }
        .btn-soft { background: #E6F3FA; color: #0B52CC; }
        .btn-soft:hover { background: #D3E9F6; }
        .btn:focus-visible { outline: 3px solid rgba(11, 82, 204, .45); outline-offset: 2px; }
    </style>
</head>
<body>
    <main class="card">
        <img class="logo" src="{{ config('mavira.brand.logo') }}" alt="{{ config('mavira.brand.name', 'Mavira Health') }}">
        <span class="code">@yield('code')</span>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a class="btn btn-soft" href="javascript:history.back()">Go back</a>
            <a class="btn btn-primary" href="{{ url(request()->is('admin*') ? '/admin' : '/care') }}">{{ request()->is('admin*') ? 'Admin home' : 'My dashboard' }}</a>
        </div>
    </main>
</body>
</html>
