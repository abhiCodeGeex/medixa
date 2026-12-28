<style>
    :root {
        --mx-blue: {{ config('mavira.brand.primary') }};
        --mx-blue-dark: #0A44A8;
        --mx-teal: {{ config('mavira.brand.accent') }};
        --mx-navy: {{ config('mavira.brand.navy') }};
        --mx-sidebar: #1A3D53;
        --mx-bg: #F5F9FC;
        --mx-soft: #E6F3FA;
        --mx-line: #D9E6EF;
        --mx-muted: #5F7383;
        --mx-warn: #B7791F;
        --mx-danger: #C53030;
        --mx-ok: #0B52CC;
    }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: "Segoe UI", system-ui, -apple-system, Helvetica, Arial, sans-serif; color: var(--mx-navy); background: var(--mx-bg); font-size: 15px; }
    a { color: var(--mx-blue); }
    h1, h2, h3 { color: var(--mx-navy); }
    .mx-muted { color: var(--mx-muted); }
    .mx-body { display: flex; min-height: 100vh; }
    .mx-sidebar { width: 246px; flex: 0 0 246px; background: var(--mx-sidebar); color: #cfe0ea; display: flex; flex-direction: column; padding: 34px 18px 22px; position: sticky; top: 0; height: 100vh; }
    .mx-brand { text-decoration: none; padding: 0 17px 8px; display: block; }
    .mx-brand-name { color: #19B7DA; font-size: 27px; font-weight: 800; display: block; line-height: 1; }
    .mx-brand-name span { color: #fff; }
    .mx-brand-tag { color: #cfe0ea; font-size: 11px; }
    .mx-nav { display: flex; flex-direction: column; gap: 4px; margin-top: 8px; }
    .mx-nav-link { color: #c3d5e0; text-decoration: none; padding: 14px 24px; border-radius: 10px; }
    .mx-nav-link:hover { background: rgba(255,255,255,.07); color: #fff; }
    .mx-nav-link.is-active { background: var(--mx-blue); color: #fff; font-weight: 700; }
    .mx-nav-badge { display: inline-block; min-width: 20px; padding: 1px 6px; margin-left: 6px; border-radius: 999px; background: #E53E3E; color: #fff; font-size: 11px; font-weight: 700; text-align: center; }
    .mx-sidebar-foot { margin-top: auto; padding: 0 17px; font-size: 13px; }
    .mx-user { color: #fff; font-weight: 600; margin-bottom: 4px; }
    .mx-link-btn { background: none; border: 0; color: #9fc3d8; padding: 0; cursor: pointer; font: inherit; text-decoration: underline; }
    .mx-site { margin-top: 18px; font-size: 11px; color: #9fb4c1; }
    .mx-main { flex: 1; min-width: 0; padding: 36px 40px 60px; }
    .mx-page-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 22px; flex-wrap: wrap; }
    .mx-page-head h1 { font-size: 32px; margin: 0; }
    .mx-page-head p { margin: 4px 0 0; }
    .mx-head-actions { display: flex; gap: 10px; flex-wrap: wrap; }
    .mx-card { background: #fff; border: 1px solid var(--mx-line); border-radius: 16px; padding: 22px 24px; margin-bottom: 18px; }
    .mx-card h2 { font-size: 20px; margin: 0 0 14px; }
    .mx-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; border: 0; border-radius: 999px; padding: 10px 22px; font-weight: 700; font-size: 14px; text-decoration: none; cursor: pointer; font-family: inherit; }
    .mx-btn-primary { background: var(--mx-blue); color: #fff; }
    .mx-btn-primary:hover { background: var(--mx-blue-dark); }
    .mx-btn-soft { background: var(--mx-soft); color: var(--mx-blue); }
    .mx-btn-danger { background: #FDECEC; color: var(--mx-danger); }
    .mx-btn-sm { padding: 7px 16px; font-size: 13px; }
    .mx-badge { display: inline-block; font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 999px; background: var(--mx-soft); color: var(--mx-blue); }
    .mx-badge-ok { background: var(--mx-soft); color: var(--mx-ok); }
    .mx-badge-warn { background: #FEF3DC; color: var(--mx-warn); }
    .mx-badge-muted { background: #EEF2F5; color: var(--mx-muted); }
    .mx-table { width: 100%; border-collapse: collapse; }
    .mx-table th, .mx-table td { text-align: left; padding: 12px 10px; border-bottom: 1px solid var(--mx-line); vertical-align: top; }
    .mx-table th { font-size: 13px; color: var(--mx-muted); font-weight: 600; }
    .mx-field { margin-bottom: 16px; }
    .mx-field label { display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; }
    .mx-field input[type=text], .mx-field input[type=email], .mx-field input[type=password], .mx-field input[type=date], .mx-field input[type=tel], .mx-field input[type=search], .mx-field select, .mx-field textarea {
        width: 100%; border: 1px solid var(--mx-line); border-radius: 10px; padding: 10px 12px; font: inherit; background-color: #fff; color: var(--mx-navy);
    }
    .mx-field select { padding-right: 38px; }
    .mx-field textarea { min-height: 90px; }
    .mx-field input:focus, .mx-field select:focus, .mx-field textarea:focus { outline: 2px solid var(--mx-blue); outline-offset: 1px; }
    .mx-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
    .mx-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
    .mx-stat { background: #fff; border: 1px solid var(--mx-line); border-radius: 16px; padding: 24px; }
    .mx-stat strong { display: block; font-size: 32px; }
    .mx-stat span { color: var(--mx-muted); font-size: 14px; }
    .mx-flash { background: var(--mx-soft); color: var(--mx-blue); border-radius: 12px; padding: 12px 16px; margin-bottom: 18px; font-weight: 600; }
    .mx-errors { background: #FDECEC; color: #8B1E1E; border-radius: 12px; padding: 12px 16px; margin-bottom: 18px; }
    .mx-errors ul { margin: 0; padding-left: 18px; }
    .mx-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; background: #fff; border: 1px solid var(--mx-line); border-radius: 14px; padding: 14px 22px; margin-bottom: 14px; }
    .mx-nav-toggle, .mx-burger, .mx-nav-scrim { display: none; }

    /* ---------- Design polish (shared by every care, auth and public page) ---------- */
    body { line-height: 1.5; -webkit-font-smoothing: antialiased; text-rendering: optimizeLegibility; }
    a { text-underline-offset: 2px; }
    /* Plain text links only: buttons and other styled links keep their own text colour on hover. */
    a:not([class]):hover { color: var(--mx-blue-dark); }
    h1, h2, h3 { line-height: 1.25; letter-spacing: -.01em; }
    :focus-visible { outline: 3px solid rgba(11, 82, 204, .45); outline-offset: 2px; }

    /* Sidebar */
    .mx-sidebar { overflow-y: auto; }
    .mx-nav-link { padding: 11px 18px; font-size: 14.5px; font-weight: 500; transition: background .15s, color .15s; }
    .mx-nav-link.is-active { box-shadow: 0 4px 12px rgba(11, 82, 204, .35); }
    .mx-sidebar-foot { border-top: 1px solid rgba(255,255,255,.08); padding-top: 16px; margin-top: 24px; }
    .mx-link-btn:hover { color: #fff; }

    /* Page head */
    .mx-page-head h1 { font-size: 28px; font-weight: 750; }
    .mx-head-actions { align-items: center; }

    /* Cards and stats */
    .mx-card, .mx-stat, .mx-row { box-shadow: 0 1px 2px rgba(16, 44, 63, .04), 0 2px 8px rgba(16, 44, 63, .04); }
    .mx-card h2 { font-size: 18px; font-weight: 700; }
    .mx-stat strong { line-height: 1.1; margin-bottom: 4px; }

    /* Buttons */
    .mx-btn { min-height: 40px; line-height: 1.2; white-space: nowrap; transition: background .15s, color .15s, box-shadow .15s, transform .05s; }
    .mx-btn:active { transform: translateY(1px); }
    .mx-btn-primary { box-shadow: 0 1px 2px rgba(11, 82, 204, .25); }
    .mx-btn-primary:hover { color: #fff; box-shadow: 0 4px 12px rgba(11, 82, 204, .28); }
    .mx-btn-soft:hover { background: #D3E9F6; color: var(--mx-blue-dark); }
    .mx-btn-danger:hover { background: #F9D7D7; color: #9B1C1C; }
    .mx-btn-sm { min-height: 32px; }
    .mx-btn-link { background: none; color: var(--mx-muted); font-weight: 600; padding-left: 12px; padding-right: 12px; }
    .mx-btn-link:hover { color: var(--mx-blue); background: var(--mx-soft); }
    .mx-btn[disabled], .mx-btn:disabled { opacity: .55; cursor: not-allowed; transform: none; box-shadow: none; }

    /* Badges */
    .mx-badge { line-height: 1.5; vertical-align: middle; white-space: nowrap; }

    /* Form controls: every text-like input, select and textarea looks the same, in or out of .mx-field */
    :where(input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=hidden]):not([type=submit]):not([type=button]):not([type=range]):not([type=color]), select, textarea) {
        font: inherit; font-size: 15px; color: var(--mx-navy); background-color: #fff;
        border: 1px solid #C9D8E3; border-radius: 10px; padding: 10px 12px; min-height: 44px;
        transition: border-color .15s, box-shadow .15s; max-width: 100%;
    }
    .mx-field :where(input, select, textarea):not([type=checkbox]):not([type=radio]):not([type=file]) { width: 100%; }
    :where(input, select, textarea):hover:not(:disabled):not([type=checkbox]):not([type=radio]):not([type=file]) { border-color: #A9C1D2; }
    :where(input, select, textarea):focus:not([type=checkbox]):not([type=radio]):not([type=file]),
    .mx-field input:focus, .mx-field select:focus, .mx-field textarea:focus {
        outline: none; border-color: var(--mx-blue); box-shadow: 0 0 0 3px rgba(11, 82, 204, .15);
    }
    :where(input, select, textarea):disabled { background: #F2F6F9; color: var(--mx-muted); cursor: not-allowed; }
    :where(input, textarea)::placeholder { color: #8FA2B1; }
    textarea { resize: vertical; line-height: 1.5; }
    select {
        appearance: none; -webkit-appearance: none; padding-right: 38px; cursor: pointer;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1.5l5 5 5-5' fill='none' stroke='%235F7383' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 14px center; background-size: 12px 8px;
    }
    select[multiple] { background-image: none; padding-right: 12px; }
    input[type=checkbox], input[type=radio] { width: 18px; height: 18px; accent-color: var(--mx-blue); vertical-align: -3px; cursor: pointer; margin: 0 6px 0 0; }
    label:has(> input[type=checkbox]), label:has(> input[type=radio]) { cursor: pointer; font-weight: 500; }
    input[type=file] { font: inherit; font-size: 14px; color: var(--mx-muted); max-width: 100%; }
    input[type=file]::file-selector-button {
        font: inherit; font-size: 13px; font-weight: 700; color: var(--mx-blue); background: var(--mx-soft);
        border: 0; border-radius: 999px; padding: 8px 16px; margin-right: 12px; cursor: pointer;
    }
    input[type=file]::file-selector-button:hover { background: #D3E9F6; }
    .mx-field label { color: var(--mx-navy); }
    .mx-field small, .mx-hint { display: block; color: var(--mx-muted); font-size: 13px; margin-top: 6px; }
    .mx-field-error, .mx-field .error { color: var(--mx-danger); font-size: 13px; margin-top: 6px; display: block; }
    .mx-field :where(input, select, textarea)[aria-invalid=true], .mx-field .is-invalid { border-color: var(--mx-danger); }

    /* Tables */
    .mx-table th { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; font-weight: 700; background: #F8FBFD; white-space: nowrap; }
    .mx-table td { font-size: 14.5px; vertical-align: middle; }
    .mx-table tbody tr { transition: background .12s; }
    .mx-table tbody tr:hover { background: #F8FBFD; }
    .mx-table tbody tr:last-child td { border-bottom: 0; }
    .mx-table :where(select, input:not([type=checkbox]):not([type=radio])) { min-height: 36px; padding-top: 6px; padding-bottom: 6px; font-size: 14px; }
    .mx-table select { padding-right: 34px; min-width: 230px; }
    /* .mx-row inside a card is a layout helper (heading + button), not another boxed row */
    .mx-card .mx-row { background: none; border: 0; box-shadow: none; padding: 0; border-radius: 0; margin-bottom: 14px; }
    .mx-card .mx-row h2, .mx-card .mx-row h3 { margin: 0; }

    /* Messages */
    .mx-flash { border: 1px solid #BFDDF0; display: flex; gap: 10px; align-items: center; }
    .mx-flash::before { content: "✓"; display: inline-grid; place-items: center; width: 22px; height: 22px; flex: 0 0 22px; border-radius: 50%; background: var(--mx-blue); color: #fff; font-size: 13px; }
    .mx-errors { border: 1px solid #F4C7C7; }

    /* Pagination (mavira.partials.pagination) */
    .mx-pager { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 16px; }
    .mx-pager-info { margin: 0; font-size: 13px; color: var(--mx-muted); }
    .mx-pager-list { display: flex; gap: 6px; list-style: none; margin: 0; padding: 0; flex-wrap: wrap; align-items: center; }
    .mx-pager-btn { display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 12px;
        border: 1px solid var(--mx-line); border-radius: 10px; background: #fff; color: var(--mx-navy); font-size: 14px; font-weight: 600; text-decoration: none; }
    a.mx-pager-btn:hover { border-color: var(--mx-blue); color: var(--mx-blue); background: var(--mx-soft); }
    .mx-pager-btn.is-current { background: var(--mx-blue); border-color: var(--mx-blue); color: #fff; }
    .mx-pager-btn.is-disabled { color: #A9B7C2; background: #F8FBFD; cursor: not-allowed; }
    .mx-pager-gap { padding: 0 4px; color: var(--mx-muted); }

    @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }

    @media (max-width: 860px) {
        .mx-body { display: block; }
        .mx-sidebar { position: fixed; left: -270px; z-index: 30; transition: left .2s; box-shadow: 0 0 40px rgba(0,0,0,.25); }
        .mx-nav-toggle:checked ~ .mx-sidebar { left: 0; }
        .mx-nav-toggle:checked ~ .mx-nav-scrim { display: block; position: fixed; inset: 0; background: rgba(16, 44, 63, .45); z-index: 25; }
        .mx-burger { display: inline-grid; place-items: center; width: 44px; height: 44px; border-radius: 12px; background: #fff; border: 1px solid var(--mx-line); font-size: 22px; cursor: pointer; margin-bottom: 14px; }
        .mx-main { padding: 18px 16px 40px; }
        .mx-page-head h1 { font-size: 24px; }
        .mx-head-actions { width: 100%; }
        .mx-card { padding: 18px 16px; border-radius: 14px; }
        .mx-grid-2, .mx-grid-3 { grid-template-columns: 1fr; gap: 0 18px; }
        .mx-row { flex-wrap: wrap; padding: 14px 16px; }
        .mx-table { display: block; overflow-x: auto; }
        .mx-table select { min-width: 170px; }
        /* 16px stops iOS zooming into the field on focus */
        :where(input:not([type=checkbox]):not([type=radio]):not([type=file]), select, textarea) { font-size: 16px; }
    }
</style>
