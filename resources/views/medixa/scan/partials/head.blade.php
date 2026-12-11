@push('styles')
    <meta name="robots" content="noindex,nofollow">
    <style>
        .mx-scan { max-width: 760px; margin: 32px auto 56px; padding: 0 16px; }
        .mx-scan-head { display: flex; align-items: center; gap: 16px; margin-bottom: 20px; }
        .mx-scan-photo { width: 72px; height: 72px; border-radius: 50%; background: #e6eef9; color: var(--mx-navy, #183E55); display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 700; flex: none; }
        .mx-scan-head h1 { margin: 0; font-size: 26px; }
        .mx-scan-cards { display: grid; gap: 14px; margin: 18px 0; }
        .mx-scan-card h2 { margin: 0 0 10px; font-size: 18px; color: #b42318; }
        .mx-scan-card dl { margin: 0; display: grid; grid-template-columns: minmax(120px, 35%) 1fr; gap: 6px 14px; }
        .mx-scan-card dt { color: #5b6b78; font-size: 14px; }
        .mx-scan-card dd { margin: 0; font-weight: 600; }
        .mx-scan-card-red { border-left: 5px solid #b42318; background: #FEF3F2; }
        .mx-scan-card-orange { border-left: 5px solid #c2620a; background: #FFF6ED; }
        .mx-scan-card-orange h2 { color: #b45309; }
        .mx-scan-item { padding: 8px 0; border-bottom: 1px solid #EEF3F7; }
        .mx-scan-item:last-of-type { border-bottom: 0; margin-bottom: 8px; }
        .mx-scan-item strong { font-size: 16px; }
        .mx-scan-item-label { color: #5b6b78; font-size: 14px; }
        .mx-scan-login { display: block; text-align: center; font-size: 18px; padding: 16px; margin-top: 20px; }
        .mx-scan-alert { border-left: 4px solid #b42318; }
        .mx-scan-alert-btn { background: #b42318; color: #fff; width: 100%; border: 0; cursor: pointer; }
        @media (max-width: 520px) { .mx-scan-card dl { grid-template-columns: 1fr; } }
    </style>
@endpush
