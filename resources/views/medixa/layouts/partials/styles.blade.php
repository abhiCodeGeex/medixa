<style>
    :root {
        --mx-blue: {{ config('medixa.brand.primary') }};
        --mx-blue-dark: #0A44A8;
        --mx-teal: {{ config('medixa.brand.accent') }};
        --mx-navy: {{ config('medixa.brand.navy') }};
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
        width: 100%; border: 1px solid var(--mx-line); border-radius: 10px; padding: 10px 12px; font: inherit; background: #fff; color: var(--mx-navy);
    }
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
    .mx-nav-toggle, .mx-burger { display: none; }
    @media (max-width: 860px) {
        .mx-body { display: block; }
        .mx-sidebar { position: fixed; left: -260px; z-index: 20; transition: left .2s; }
        .mx-nav-toggle:checked ~ .mx-sidebar { left: 0; }
        .mx-burger { display: inline-block; font-size: 24px; cursor: pointer; margin-bottom: 10px; }
        .mx-main { padding: 20px 16px 40px; }
        .mx-grid-2, .mx-grid-3 { grid-template-columns: 1fr; }
        .mx-row { flex-wrap: wrap; }
        .mx-table { display: block; overflow-x: auto; }
    }
</style>
