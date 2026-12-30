{{-- Styles shared by the Mavira Health marketing pages (home + resources/views/mavira/site). --}}
<style>
    .mx-pub-main { overflow-x: hidden; }
    .mx-sec { padding: 64px 0; }
    .mx-sec-soft { background: #EEF6FD; }
    .mx-sec-navy { background: var(--mx-navy); color: #fff; }
    .mx-sec-navy h2, .mx-sec-navy h3 { color: #fff; }
    .mx-sec h2 { font-size: clamp(26px, 3.4vw, 36px); line-height: 1.15; margin: 0 0 14px; }
    .mx-blue { color: var(--mx-blue); }
    .mx-center { text-align: center; }
    .mx-center .mx-copy { margin-left: auto; margin-right: auto; }
    .mx-eyebrow { display: inline-block; font-size: 12px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: var(--mx-blue); margin-bottom: 8px; }
    .mx-lead { font-size: 18px; font-weight: 600; margin: 0 0 12px; }
    .mx-copy { color: var(--mx-muted); line-height: 1.65; max-width: 640px; }
    .mx-hero { background: #EEF6FD; padding: 64px 0; }
    .mx-hero h1 { font-size: clamp(34px, 5.2vw, 58px); line-height: 1.06; margin: 0 0 18px; }
    .mx-hero h1 span { display: block; }
    .mx-page-hero { background: #EEF6FD; padding: 52px 0 44px; }
    .mx-page-hero h1 { font-size: clamp(30px, 4.4vw, 46px); line-height: 1.1; margin: 0 0 12px; }
    .mx-page-hero p { color: var(--mx-muted); font-size: 17px; line-height: 1.6; max-width: 720px; margin: 0; }
    .mx-split { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: 48px; align-items: center; }
    .mx-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 26px; }
    .mx-btn-lg { padding: 13px 28px; font-size: 15px; }
    .mx-btn-outline { background: #fff; color: var(--mx-navy); border: 1px solid var(--mx-line); }
    .mx-btn-white { background: #fff; color: var(--mx-blue); }
    .mx-step { background: #fff; border: 1px solid var(--mx-line); border-radius: 18px; padding: 26px; }
    .mx-step .mx-num { color: var(--mx-blue); font-weight: 800; font-size: 13px; letter-spacing: .1em; }
    .mx-step h3 { margin: 8px 0 8px; font-size: 20px; }
    .mx-step p { margin: 0; color: var(--mx-muted); line-height: 1.55; }
    .mx-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
    .mx-chip { background: var(--mx-soft); color: var(--mx-blue); border-radius: 999px; padding: 7px 14px; font-size: 13px; font-weight: 700; }
    .mx-list { padding-left: 20px; line-height: 1.7; color: var(--mx-muted); margin: 0; }
    .mx-list li strong { color: var(--mx-navy); }
    .mx-prose { max-width: 820px; line-height: 1.7; }
    .mx-prose h2 { font-size: 22px; margin: 32px 0 8px; }
    .mx-prose p, .mx-prose li { color: #3c5567; }
    .mx-draft { background: #FEF3DC; color: #7A4F0E; border-radius: 12px; padding: 12px 16px; font-weight: 700; margin-bottom: 24px; }
    .mx-faq details { background: #fff; border: 1px solid var(--mx-line); border-radius: 14px; padding: 16px 20px; margin-bottom: 12px; }
    .mx-faq summary { font-weight: 700; cursor: pointer; }
    .mx-faq details p { color: var(--mx-muted); line-height: 1.6; margin: 10px 0 0; }
    .mx-table-wrap { overflow-x: auto; }
    .mx-hp { position: absolute; left: -10000px; width: 1px; height: 1px; overflow: hidden; }
    .mx-cta { text-align: center; padding: 56px 0; }
    .mx-cta h2 { color: #fff; margin: 0 0 22px; font-size: clamp(24px, 3.2vw, 34px); }
    /* ID card + wristband graphics */
    .mx-id-card { background: #fff; border: 1px solid var(--mx-line); border-radius: 20px; padding: 22px; box-shadow: 0 14px 34px rgba(24,62,85,.10); display: flex; gap: 18px; align-items: center; justify-content: space-between; }
    .mx-id-label { font-size: 12px; font-weight: 800; letter-spacing: .14em; color: var(--mx-blue); }
    .mx-id-card strong { display: block; font-size: 20px; margin-top: 6px; }
    .mx-qr { width: 104px; height: 104px; flex: 0 0 104px; border-radius: 8px; background: #fff; display: block; }
    .mx-scan-card { background: var(--mx-navy); color: #fff; border-radius: 20px; padding: 22px; margin-top: 16px; }
    .mx-scan-card .mx-site-url { font-weight: 800; font-size: 18px; }
    .mx-scan-card p { color: #c8d9e5; margin: 4px 0 14px; font-size: 14px; }
    .mx-scan-inner { background: #fff; color: var(--mx-navy); border-radius: 14px; padding: 14px 16px; }
    .mx-scan-inner strong { display: block; }
    .mx-scan-inner small { color: var(--mx-ok); font-weight: 700; }
    .mx-profile-row { display: flex; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--mx-line); flex-wrap: wrap; }
    .mx-profile-row:last-child { border-bottom: 0; }
    .mx-dot-ok { color: #1E8E5A; font-weight: 700; }
    .mx-warn-txt { color: var(--mx-warn); font-weight: 700; }
    .mx-wristband { display: flex; justify-content: center; }
    .mx-wristband svg { width: 100%; max-width: 460px; height: auto; }
    .mx-login-card { background: #fff; border: 1px solid var(--mx-line); border-radius: 18px; padding: 20px 22px; margin-top: 26px; max-width: 560px; }
    .mx-login-card h2 { font-size: 18px; margin: 0 0 12px; }
    .mx-login-card .mx-field { margin-bottom: 12px; }
    .mx-login-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .mx-small { font-size: 13px; color: var(--mx-muted); margin: 8px 0 0; }
    @media (max-width: 860px) {
        .mx-split { grid-template-columns: minmax(0, 1fr); gap: 32px; }
        .mx-sec { padding: 44px 0; }
        .mx-hero { padding: 40px 0; }
        .mx-login-row { grid-template-columns: 1fr; }
        .mx-grid-2, .mx-grid-3 { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 420px) {
        .mx-id-card { flex-direction: column; align-items: flex-start; }
        .mx-wrap { padding: 0 16px; }
    }
</style>
@include('mavira.site.partials.landing-styles')
