<!DOCTYPE html>
<html lang="en">
<head>
    {{-- Mavira Health mobile web app (PWA). Shell only: everything is loaded from /api/v1 with a Bearer token. --}}
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Mavira Health</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0B52CC">
    <meta name="mavira-vapid-key" content="{{ $vapidKey }}">
    <meta name="mavira-api" content="{{ $apiBase }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Mavira Health">
    <link rel="manifest" href="/mavira.webmanifest">
    <link rel="icon" href="/images/mavira/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/images/mavira/app-icon-192.png">
    <style>
        :root { --navy: #183E55; --blue: #0B52CC; --teal: #14B8C4; --bg: #F4F7FB; --card: #fff; --muted: #5F7486; --line: #E2E8F0; --danger: #B42318; --ok: #067647; }
        * { box-sizing: border-box; }
        html, body { margin: 0; height: 100%; }
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--bg); color: var(--navy); font-size: 16px; -webkit-tap-highlight-color: transparent; }
        button, input, select, textarea { font: inherit; }
        [hidden] { display: none !important; }
        .top { position: sticky; top: 0; z-index: 5; background: var(--navy); color: #fff; padding: calc(env(safe-area-inset-top) + 12px) 16px 12px; display: flex; align-items: center; gap: 12px; min-height: 56px; }
        .top img.logo { height: 26px; }
        .top h1 { font-size: 18px; margin: 0; flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .top .back { background: none; border: 0; color: #fff; font-size: 26px; line-height: 1; padding: 0 6px 0 0; cursor: pointer; }
        main { padding: 16px 16px calc(84px + env(safe-area-inset-bottom)); max-width: 720px; margin: 0 auto; }
        .tabs { position: fixed; bottom: 0; left: 0; right: 0; background: #fff; border-top: 1px solid var(--line); display: flex; padding-bottom: env(safe-area-inset-bottom); z-index: 5; }
        .tabs button { flex: 1; background: none; border: 0; padding: 8px 0 10px; color: var(--muted); font-size: 12px; display: flex; flex-direction: column; align-items: center; gap: 2px; cursor: pointer; position: relative; }
        .tabs button svg { width: 24px; height: 24px; }
        .tabs button.on { color: var(--blue); font-weight: 600; }
        .tabs .badge { position: absolute; top: 4px; left: 55%; background: var(--danger); color: #fff; border-radius: 10px; font-size: 11px; padding: 0 6px; }
        .card { background: var(--card); border-radius: 14px; box-shadow: 0 1px 2px rgba(16,44,63,.08); padding: 16px; margin-bottom: 12px; }
        .card h2 { font-size: 16px; margin: 0 0 10px; }
        .field { padding: 8px 0; border-top: 1px solid var(--line); }
        .field:first-of-type { border-top: 0; }
        .field .l { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .03em; }
        .field .v { white-space: pre-wrap; word-break: break-word; margin-top: 2px; }
        .field .v.empty { color: #9AA9B6; }
        label { display: block; font-size: 14px; font-weight: 600; margin: 12px 0 6px; }
        input[type=text], input[type=email], input[type=password], input[type=search], select, textarea { width: 100%; padding: 12px; border: 1px solid #C9D4DF; border-radius: 10px; background: #fff; color: var(--navy); }
        textarea { min-height: 96px; resize: vertical; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 13px 16px; border-radius: 10px; border: 0; background: var(--blue); color: #fff; font-weight: 600; cursor: pointer; margin-top: 14px; text-decoration: none; }
        .btn.secondary { background: #E8F0FD; color: var(--blue); }
        .btn.danger { background: #FDECEC; color: var(--danger); }
        .btn:disabled { opacity: .6; }
        .msg { border-radius: 10px; padding: 10px 12px; margin: 12px 0; font-size: 14px; }
        .msg.err { background: #FDECEC; color: var(--danger); }
        .msg.ok { background: #E7F6EC; color: var(--ok); }
        .msg.info { background: #E8F0FD; color: var(--blue); }
        .muted { color: var(--muted); font-size: 14px; }
        .list { list-style: none; margin: 0; padding: 0; }
        .row { display: flex; align-items: center; gap: 12px; background: #fff; border-radius: 14px; padding: 12px; margin-bottom: 10px; box-shadow: 0 1px 2px rgba(16,44,63,.08); cursor: pointer; border: 0; width: 100%; text-align: left; color: inherit; }
        .row .main { flex: 1; min-width: 0; }
        .row .name { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .row .sub { font-size: 13px; color: var(--muted); }
        .row.unread { border-left: 4px solid var(--blue); }
        .avatar { width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg, var(--teal), var(--blue)); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex: none; overflow: hidden; }
        .avatar.lg { width: 72px; height: 72px; font-size: 24px; }
        .avatar img { width: 100%; height: 100%; object-fit: cover; }
        .pill { display: inline-block; font-size: 12px; padding: 2px 8px; border-radius: 999px; background: #E8F0FD; color: var(--blue); margin-right: 4px; }
        .pill.needs_attention { background: #FEF0C7; color: #93370D; }
        .pill.inactive { background: #EEF2F6; color: var(--muted); }
        .hero { display: flex; gap: 14px; align-items: center; }
        .hero h2 { margin: 0 0 4px; font-size: 20px; }
        .video-wrap { position: relative; background: #000; border-radius: 14px; overflow: hidden; aspect-ratio: 1 / 1; }
        .video-wrap video { width: 100%; height: 100%; object-fit: cover; }
        .video-wrap .frame { position: absolute; inset: 18%; border: 3px solid rgba(255,255,255,.85); border-radius: 16px; }
        .note { border-top: 1px solid var(--line); padding: 10px 0; }
        .note:first-child { border-top: 0; }
        .note .meta { font-size: 12px; color: var(--muted); }
        .note .body { white-space: pre-wrap; margin-top: 4px; word-break: break-word; }
        .center { text-align: center; }
        .login-wrap { min-height: 100%; display: flex; flex-direction: column; justify-content: center; padding: 24px 16px; max-width: 420px; margin: 0 auto; }
        .login-wrap .brand { text-align: center; margin-bottom: 20px; }
        .login-wrap .brand img { width: 72px; height: 72px; }
        .login-wrap .brand h1 { margin: 8px 0 0; font-size: 26px; }
        a { color: var(--blue); }
        .linkbtn { background: none; border: 0; color: var(--blue); padding: 0; cursor: pointer; text-decoration: underline; font-size: 14px; }
        .spinner { margin: 24px auto; width: 28px; height: 28px; border: 3px solid #C9D4DF; border-top-color: var(--blue); border-radius: 50%; animation: spin .8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <noscript><p style="padding:16px">Mavira Health needs JavaScript to run.</p></noscript>

    {{-- Login (email + password, then the two-factor code when the account has it on). --}}
    <section id="login" class="login-wrap" hidden>
        <div class="brand">
            <img src="/images/mavira/icon.svg" alt="">
            <h1>Mavira Health</h1>
            <p class="muted">Sign in with your Mavira Health care account.</p>
        </div>
        <form id="login-form" class="card" novalidate>
            <div id="login-msg"></div>
            <div id="login-step-1">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="username" required>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <div id="login-step-2" hidden>
                <label for="code" id="code-label">Authenticator code</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="10">
                <p class="muted"><button type="button" class="linkbtn" id="use-recovery">Use a recovery code instead</button></p>
            </div>
            <button class="btn" type="submit" id="login-submit">Sign in</button>
        </form>
        <p class="center muted"><a href="{{ url('/care/forgot-password') }}">Forgot password?</a> · <a href="{{ url('/care/register') }}">Create account</a></p>
    </section>

    {{-- Signed-in app. --}}
    <section id="app" hidden>
        <header class="top">
            <button class="back" id="back" type="button" aria-label="Back" hidden>&lsaquo;</button>
            <img class="logo" id="top-logo" src="/images/mavira/logo-white.svg" alt="Mavira Health">
            <h1 id="title"></h1>
        </header>
        <main id="view" aria-live="polite"></main>
        <nav class="tabs" aria-label="Main">
            <button type="button" data-tab="people"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/><path d="M16 4a4 4 0 0 1 0 8M22 21c0-3-2-5-4-5.6"/></svg>People</button>
            <button type="button" data-tab="scan"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7V3h4M21 7V3h-4M3 17v4h4M21 17v4h-4"/><rect x="7" y="7" width="10" height="10" rx="1"/></svg>Scan</button>
            <button type="button" data-tab="alerts"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>Alerts<span class="badge" id="alert-badge" hidden></span></button>
            <button type="button" data-tab="account"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>Account</button>
        </nav>
    </section>

    <script src="/js/mavira-push.js" defer></script>
    <script src="/js/mavira-app.js" defer></script>
</body>
</html>
