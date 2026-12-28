{{-- Owner panel styles (layout + patient profile). Matches the client mock; see mavira.layouts.app. --}}
<style>
/* ===== Owner panel (mock: Mavira layout, Mavira Health brand) ===== */
.mxo { --o-navy: #0B2A4A; --o-nav: #063A73; --o-nav2: #0A4F95; --o-blue: #0E5FA8; --o-blue2: #1C78C4; --o-sky: #2B95D6; --o-line: #DCE6EF; --o-row: #F4F8FC; --o-text: #1B2A3A; --o-muted: #5E6E7E; --o-bg: #F4F7FA;
    margin: 0; background: var(--o-bg); color: var(--o-text); font-family: "Segoe UI", system-ui, -apple-system, Helvetica, Arial, sans-serif; font-size: 14px; display: flex; flex-direction: column; min-height: 100vh; }
.mxo *, .mxo *::before, .mxo *::after { box-sizing: border-box; }
.mxo svg { flex: none; }

/* Header */
.mxo-header { background: #fff; display: flex; align-items: center; gap: 26px; padding: 0 20px; height: 62px; border-bottom: 1px solid #E6ECF2; }
.mxo-logo { color: inherit; display: flex; align-items: center; gap: 10px; text-decoration: none; }
.mxo-logo img { width: 44px; height: 44px; }
.mxo-logo-name { display: block; font-size: 27px; line-height: 1; font-weight: 800; letter-spacing: -.5px; color: #0A3FA8; }
.mxo-logo-name b { color: #14B8C4; font-weight: 800; }
.mxo-logo-tag { display: block; font-size: 11px; letter-spacing: 1.6px; color: #6A7C8E; margin-top: 3px; }
.mxo-divider { width: 1px; height: 30px; background: #9FB0C0; }
.mxo-tags { display: flex; align-items: center; gap: 14px; font-size: 14px; font-weight: 500; color: #1E3550; flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; }
.mxo-tags i { width: 1px; height: 16px; background: #7F93A6; }
.mxo-date { display: flex; align-items: center; gap: 10px; font-size: 16px; font-weight: 700; color: var(--o-navy); white-space: nowrap; }
.mxo-date svg { color: #22374F; }

/* Main nav */
.mxo-nav { background: linear-gradient(180deg, #08427F 0%, #053466 100%); height: 42px; display: flex; align-items: center; padding: 0 20px; gap: 4px; }
.mxo-navlinks a, .mxo-menu > summary {  display: inline-flex; align-items: center; gap: 10px; color: #fff; text-decoration: none; font-size: 14.5px; font-weight: 600; height: 32px; padding: 0 18px; border-radius: 6px; margin-right: 22px; }
.mxo-navlinks a:hover { background: rgba(255,255,255,.08); }
.mxo-navlinks a.is-active { background: linear-gradient(180deg, #2C8BC8, #1B6FB0); box-shadow: inset 0 0 0 1px rgba(255,255,255,.12); }
.mxo-nav-badge { background: #E53E3E; color: #fff; font-size: 11px; border-radius: 999px; padding: 0 6px; line-height: 17px; }
.mxo-nav-right { margin-left: auto; display: flex; align-items: center; gap: 6px; }
.mxo-menu { position: relative; }
.mxo-menu summary { list-style: none; cursor: pointer; margin: 0; }
.mxo-menu summary::-webkit-details-marker { display: none; }
.mxo-menu-pop { position: absolute; right: 0; top: 38px; background: #fff; border: 1px solid var(--o-line); border-radius: 10px; box-shadow: 0 12px 30px rgba(9,40,80,.18); min-width: 210px; padding: 6px; z-index: 50; }
.mxo-menu-pop a, .mxo-menu-pop button { display: flex; width: 100%; align-items: center; gap: 10px; padding: 9px 12px; border-radius: 7px; color: var(--o-text); text-decoration: none; font: inherit; font-size: 14px; background: none; border: 0; cursor: pointer; text-align: left; margin: 0; height: auto; }
.mxo-menu-pop a:hover, .mxo-menu-pop button:hover { background: #EEF4FA; }
.mxo-menu-pop hr { border: 0; border-top: 1px solid var(--o-line); margin: 6px 0; }

/* Search bar */
.mxo-searchbar { background: linear-gradient(90deg, #0A6BB0 0%, #0B5A9E 18%, #0A5799 100%); height: 56px; display: grid; grid-template-columns: 184px minmax(0, 1fr) 402px; align-items: center; gap: 8px; padding: 0 20px; box-shadow: inset 0 -2px 0 rgba(0,0,0,.06); }
.mxo-searchbar-title { padding-left: 2px; display: flex; align-items: center; gap: 14px; color: #fff; font-size: 16px; font-weight: 700; white-space: nowrap; }
.mxo-search { width: 100%; display: flex; height: 36px; background: #fff; border-radius: 6px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,.15); }
.mxo-search input { flex: 1; height: 100%; min-height: 0; box-shadow: none; border: 0; padding: 0 14px; font: inherit; font-size: 14px; color: var(--o-text); outline: none; min-width: 0; background: transparent; }
.mxo-search button { width: 46px; border: 0; background: #EEF3F8; color: #0D3A66; cursor: pointer; display: grid; place-items: center; }
.mxo-newbtn { justify-self: end; display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 22px; border-radius: 7px; color: #fff; text-decoration: none; font-weight: 700; font-size: 15px; background: linear-gradient(180deg, #2AA5E8, #1683CC); border: 1px solid rgba(255,255,255,.7); box-shadow: 0 1px 3px rgba(0,0,0,.18); white-space: nowrap; }

/* Body */
.mxo-body { flex: 1; padding: 12px 20px 18px; }
.mxo-card { background: #fff; border: 1px solid var(--o-line); border-radius: 10px; box-shadow: 0 1px 3px rgba(15,50,90,.06); }

/* Footer */
.mxo-footer { background: #fff; border-top: 1px solid #E3EAF1; height: 64px; display: flex; align-items: center; gap: 34px; padding: 0 30px; font-size: 13px; color: #3B4F63; }
.mxo-footer .mxo-logo img { width: 36px; height: 36px; }
.mxo-footer .mxo-logo-name { font-size: 22px; }
.mxo-footer .mxo-logo-tag { font-size: 10px; letter-spacing: 1.2px; }
.mxo-footer-items { display: flex; align-items: center; gap: 22px; }
.mxo-footer-items span { display: inline-flex; align-items: center; gap: 8px; }
.mxo-footer-items i { width: 1px; height: 14px; background: #B8C5D2; }

/* ===== Patient profile page ===== */
.mxo-profile { display: grid; grid-template-columns: 184px minmax(0, 1fr) 402px; gap: 8px; align-items: start; }

/* Left section nav */
.mxo-snav { padding: 4px; position: sticky; top: 8px; }
.mxo-snav a { display: flex; align-items: center; gap: 11px; padding: 0 10px; height: 38.5px; text-decoration: none; color: #1E2D3D; font-weight: 500; font-size: 13.5px; border-bottom: 1px solid #E8EEF4; white-space: nowrap; }
.mxo-snav a:last-child { border-bottom: 0; }
.mxo-snav a:hover { background: #F1F6FB; }
.mxo-snav a.is-active { background: linear-gradient(180deg, #1A7DBE, #0E64A4); color: #fff; font-weight: 600; border-radius: 7px; border-bottom-color: transparent; box-shadow: 0 2px 4px rgba(14,90,160,.3); margin-bottom: 4px; }
.mxo-snav a .ic { width: 20px; height: 20px; display: grid; place-items: center; color: #155C9C; }
.mxo-snav a.is-active .ic { color: #fff; }
.ic-red { color: #D93A3A !important; }
.ic-orange { color: #F0A21C !important; }

/* Hero */
.mxo-main { min-width: 0; display: flex; flex-direction: column; gap: 8px; container-type: inline-size; }
.mxo-hero { padding: 10px 10px 0 10px; }
.mxo-hero-top { display: grid; grid-template-columns: 156px minmax(0, 1fr) 268px 116px; gap: 10px; align-items: start; }
.mxo-photo { position: relative; width: 156px; height: 178px; border-radius: 10px; overflow: hidden; background: #DDE7F0; }
.mxo-photo img, .mxo-photo .mx-avatar { width: 100% !important; height: 100% !important; object-fit: cover; border-radius: 0 !important; font-size: 54px !important; }
.mxo-photo label { position: absolute; left: 50%; bottom: 8px; transform: translateX(-50%); display: inline-flex; align-items: center; gap: 6px; background: #fff; color: #10273F; font-size: 12px; font-weight: 600; padding: 5px 10px; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,.25); cursor: pointer; white-space: nowrap; }
.mxo-photo input[type=file] { position: absolute; width: 1px; height: 1px; opacity: 0; }
.mxo-ident h1 { margin: 6px 0 6px; font-size: 26px; font-weight: 800; color: #0E1A33; letter-spacing: -.3px; line-height: 1.15; }
.mxo-idchip { display: inline-flex; gap: 6px; align-items: center; background: #E4EFFA; border-radius: 6px; padding: 4px 10px; font-size: 12px; font-weight: 700; color: #1F3550; white-space: nowrap; }
.mxo-idchip b { color: #1269B6; }
.mxo-facts { list-style: none; margin: 12px 0 0; padding: 0; display: grid; gap: 9px; font-size: 12px; color: #1E2D3D; }
.mxo-facts li { display: grid; grid-template-columns: 18px 1fr; gap: 7px; align-items: start; }
.mxo-facts svg { color: #33475C; margin-top: 1px; }
.mxo-facts b { font-weight: 700; }
.mxo-facts .is-warn { color: #B45309; font-weight: 700; }
.mxo-alerts { display: grid; gap: 9px; }
.mxo-abox { display: grid; grid-template-columns: 28px minmax(0, 1fr) 12px; gap: 7px; align-items: center; padding: 8px 8px 8px 10px; border-radius: 9px; text-decoration: none; min-height: 72px; }
.mxo-abox-red { background: #FCE5E5; border: 1px solid #F6CACA; }
.mxo-abox-orange { background: #FDF2DD; border: 1px solid #F6DFB1; }
.mxo-abox h3 { margin: 0 0 3px; font-size: 11.5px; font-weight: 800; letter-spacing: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-transform: uppercase; }
.mxo-abox-red h3 { color: #C8202B; }
.mxo-abox-orange h3 { color: #8A3A0C; }
.mxo-abox ul { margin: 0; padding: 0; list-style: none; font-size: 10.5px; color: #2A2F38; line-height: 1.5; }
.mxo-abox li { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.mxo-abox li::before { content: "\2022"; margin-right: 6px; }
.mxo-abox p { margin: 0; font-size: 12px; color: #6B7280; }
.mxo-abox .chev { color: #B4473F; }
.mxo-abox-orange .chev { color: #B76E1A; }
.mxo-qr { border: 1px solid var(--o-line); border-radius: 9px; padding: 8px 6px 6px; text-align: center; }
.mxo-qr img { width: 92px; height: 92px; display: block; margin: 0 auto; }
.mxo-qr-link { display: block; margin-top: 4px; font-size: 10.5px; color: #1157A6 !important; text-decoration: none; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 600; }
.mxo-qr-link svg { display: block; margin: 0 auto 2px; color: #1F6FBF; }

/* Action bar */
.mxo-actions { display: flex; align-items: center; gap: 6px; padding: 10px 0; margin-top: 10px; border-top: 1px solid #EDF2F7; flex-wrap: wrap; }
.mxo-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 28px; padding: 0 9px; border-radius: 6px; border: 1px solid #CFDAE5; background: linear-gradient(180deg, #fff, #F3F6F9); color: #1B2B3C; font: inherit; font-size: 11.5px; font-weight: 600; text-decoration: none; cursor: pointer; white-space: nowrap; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
.mxo-btn:hover { border-color: #A9BCCF; }
.mxo-btn-primary { background: linear-gradient(180deg, #1A80C4, #0E64A6); border-color: #0D5E9C; color: #fff; padding: 0 20px; }
.mxo-btn-primary:hover { border-color: #0A4F86; }
.mxo-actions .mxo-push { margin-left: auto; }
.mxo-actions-status { font-size: 12px; color: #0E7A3E; }

/* Section rows */
.mxo-secs { padding: 6px; }
.mxo-srow { border: 1px solid #DCE6EF; border-radius: 9px; background: linear-gradient(180deg, #FBFDFF, #F1F6FB); margin-bottom: 4px; box-shadow: 0 1px 2px rgba(15,50,90,.05); }
.mxo-srow:last-child { margin-bottom: 0; }
.mxo-srow-head { display: grid; grid-template-columns: 34px minmax(0, 1fr) auto; align-items: center; gap: 6px; min-height: 41px; padding: 0 6px 0 8px; }
.mxo-srow-ic { display: grid; place-items: center; color: #1569B0; }
.mxo-srow-title { min-width: 0; background: none; border: 0; padding: 3px 0; text-align: left; cursor: pointer; font: inherit; color: inherit; }
.mxo-srow-title strong { display: block; font-size: 13px; font-weight: 700; color: #102236; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.mxo-srow-title strong em { font-style: normal; font-weight: 500; color: #3B4C5E; }
.mxo-srow-title small { display: block; font-size: 11px; color: #4F6073; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.mxo-srow-ticks { display: flex; align-items: center; gap: 0; }
.mxo-srow-ticks form { display: contents; }
.mxo-showlbl { display: inline-flex; align-items: center; gap: 8px; font-size: 11.5px; color: #253545; margin-right: 12px; cursor: pointer; }
.mxo-sep { width: 1px; height: 18px; background: #C9D5E1; margin-right: 12px; }
.mxo-switch { position: relative; display: inline-block; width: 36px; height: 20px; }
.mxo-switch input { position: absolute; opacity: 0; inset: 0; margin: 0; cursor: pointer; z-index: 1; }
.mxo-switch span { position: absolute; inset: 0; border-radius: 999px; background: #B9C6D3; transition: background .15s; }
.mxo-switch span::after { content: ""; position: absolute; top: 2px; left: 2px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.3); transition: transform .15s; }
.mxo-switch input:checked + span { background: linear-gradient(180deg, #2A8FD6, #1673BE); }
.mxo-switch input:checked + span::after { transform: translateX(16px); }
.mxo-switch input:focus-visible + span { outline: 2px solid #0E5FA8; outline-offset: 2px; }
.mxo-tick { display: inline-flex; align-items: center; gap: 6px; font-size: 11.5px; color: #253545; width: 62px; cursor: pointer; }
.mxo-tick input { appearance: none; -webkit-appearance: none; width: 15px; height: 15px; border: 1.5px solid #9DAEBF; border-radius: 3px; background: #fff; margin: 0; display: grid; place-items: center; cursor: pointer; flex: none; }
.mxo-tick input:checked { background: #1556B8; border-color: #1556B8; }
.mxo-tick input:checked::after { content: ""; width: 8px; height: 4px; border: 2px solid #fff; border-top: 0; border-right: 0; transform: translateY(-1px) rotate(-45deg); }
.mxo-tick input:focus-visible { outline: 2px solid #0E5FA8; outline-offset: 2px; }
.mxo-chev { width: 26px; height: 26px; display: grid; place-items: center; background: none; border: 0; color: #1C2A3A; cursor: pointer; margin-left: 4px; border-radius: 6px; }
.mxo-chev:hover { background: #E3ECF5; }
.mxo-chev svg { transition: transform .15s; }
.mxo-srow.is-open .mxo-chev svg { transform: rotate(180deg); }
.mxo-srow.is-hidden .mxo-srow-title, .mxo-srow.is-hidden .mxo-srow-ic { opacity: .5; }
.mxo-srow-body { border-top: 1px solid #DCE6EF; background: #fff; padding: 12px 16px 14px 48px; border-radius: 0 0 9px 9px; }

/* Right column cards */
.mxo-side { display: flex; flex-direction: column; gap: 8px; min-width: 0; }
.mxo-panel { background: #fff; border: 1px solid #D5E0EB; border-radius: 9px; overflow: hidden; box-shadow: 0 1px 3px rgba(15,50,90,.07); }
.mxo-panel-head { display: flex; align-items: center; gap: 9px; height: 31px; padding: 0 6px 0 10px; background: linear-gradient(180deg, #0F5E9F 0%, #0A4B85 100%); color: #fff; }
.mxo .mxo-panel-head h2 { margin: 0; font-size: 13px; font-weight: 700; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1; min-width: 0; }
.mxo .mxo-panel-head h2 span { font-weight: 400; color: #D3E5F5; font-size: 11.5px; letter-spacing: -.2px; }
.mxo-panel-head .mxo-headbtn { margin-left: auto; display: inline-flex; align-items: center; gap: 5px; height: 22px; padding: 0 9px; flex: none; border-radius: 5px; border: 1px solid rgba(255,255,255,.75); background: linear-gradient(180deg, #1D8ACF, #1373B6); color: #fff; font-size: 11.5px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; font-family: inherit; }
.mxo-ptable { width: 100%; border-collapse: collapse; font-size: 11.5px; }
.mxo-ptable th { background: #EEF3F8; color: #1C2B3B; font-weight: 700; font-size: 11px; text-align: left; padding: 5px 8px; white-space: nowrap; }
.mxo-ptable td { padding: 3px 8px; border-bottom: 1px solid #EEF2F6; height: 29px; white-space: nowrap; color: #1F2E3E; vertical-align: middle; }
.mxo-ptable tr:last-child td { border-bottom: 0; }
.mxo-ptable .c { text-align: center; }
.mxo-ptable .r { text-align: right; white-space: nowrap; }
.mxo .mxo-ptable select { min-height: 0; height: 22px; border: 1px solid #C8D4E0; border-radius: 4px; font: inherit; font-size: 12px; padding: 0 20px 0 6px; background-color: #fff; background-position: right 6px center; background-size: 9px 6px; color: #1F2E3E; min-width: 78px; }
.mxo-ptable .ellip { max-width: 160px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.mxo-iconbtn { width: 26px; height: 26px; display: inline-grid; place-items: center; border: 0; background: none; color: #D04545; cursor: pointer; border-radius: 5px; padding: 0; vertical-align: middle; }
.mxo-iconbtn:hover { background: #FBEAEA; }
.mxo-iconbtn.dl { color: #22384E; }
.mxo-iconbtn.dl:hover { background: #E8F0F8; }
.mxo-panel-more { margin: 0; padding: 8px 12px 10px; text-align: right; border-top: 1px solid #E6EDF3; }
.mxo-panel-foot { padding: 8px 10px 10px; display: flex; justify-content: center; }
.mxo-btn-blue { height: 28px; padding: 0 22px; border-radius: 6px; border: 0; background: linear-gradient(180deg, #1A80C4, #0E64A6); color: #fff; font: inherit; font-size: 12.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 7px; cursor: pointer; text-decoration: none; }
.mxo-upload { padding: 6px 10px 10px; display: grid; gap: 7px; }
.mxo-file { display: flex; align-items: center; gap: 8px; border: 1px solid #D3DEE8; border-radius: 5px; padding: 3px; font-size: 12px; color: #48596B; }
.mxo-file label { background: linear-gradient(180deg, #F4F6F8, #E2E7EC); border: 1px solid #C6D0DA; border-radius: 4px; padding: 3px 10px; color: #1C2B3B; cursor: pointer; font-weight: 500; }
.mxo-file input { position: absolute; width: 1px; height: 1px; opacity: 0; }
.mxo-upload-row { display: grid; grid-template-columns: 1fr auto; gap: 10px; }
.mxo-upload-row input[type=text] { height: 28px; border: 1px solid #D3DEE8; border-radius: 5px; padding: 0 8px; font: inherit; font-size: 12px; min-width: 0; }
.mxo-doc { display: flex; align-items: center; gap: 8px; max-width: 170px; } .mxo-doc span { overflow: hidden; text-overflow: ellipsis; }
.mxo-doc svg { color: #D9534F; }
.mxo-doc.img svg { color: #2B8FCB; }
.mxo-note { display: flex; gap: 4px; align-items: center; padding-right: 6px; }
.mxo-note-main { flex: 1; min-width: 0; display: grid; grid-template-columns: 1fr auto; gap: 8px; align-items: center; padding: 8px 4px 9px 12px; text-decoration: none; color: inherit; }
.mxo-note-main:hover { background: #F7FAFD; }
.mxo-note-tools { display: flex; gap: 2px; flex: none; }
.mxo-note-tools form { margin: 0; }
.mxo-note + .mxo-note { border-top: 1px solid #EEF2F6; }
.mxo-note-meta { font-size: 11.5px; font-weight: 700; color: #1C2B3B; }
.mxo-note-meta i { font-style: normal; color: #8796A5; padding: 0 5px; font-weight: 400; }
.mxo-note-body { font-size: 11.5px; color: #2E3D4D; line-height: 1.4; margin-top: 2px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.mxo-note-chev { color: #1C2A3A; }
.mxo-empty { padding: 12px; font-size: 12.5px; color: var(--o-muted); margin: 0; }

.mxo-send { text-align: center; padding-top: 6px; }
.mxo-send > summary { list-style: none; display: inline-flex; }
.mxo-send > summary::-webkit-details-marker { display: none; }
.mxo-send[open] > summary svg:last-child { transform: rotate(180deg); }
.mxo-send-form { text-align: left; margin-top: 8px; padding: 12px; }
.mxo-sendbtn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; width: 270px; height: 36px; border-radius: 6px; background: linear-gradient(180deg, #1A84C2, #0F6AA6); color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; box-shadow: 0 2px 4px rgba(10,80,140,.25); }

/* Profile extras */
.mxo-statchip { display: inline-block; margin-left: 6px; background: #FEF3DC; color: #92400E; border-radius: 6px; padding: 4px 8px; font-size: 11.5px; font-weight: 700; vertical-align: top; }
.mxo-hidden-note { font-weight: 600; color: #8A98A7; font-size: 12px; }
.mxo-hidden-note[hidden], .mxo [data-nojs-save][hidden] { display: none !important; }
.mxo-row-status { font-size: 11px; color: #0E7A3E; margin-right: 10px; min-width: 0; white-space: nowrap; }
.mxo-row-status.is-error { color: #C53030; }
.mxo-more { color: #6B7280; }
.mxo-count { font-weight: 600; color: #4F6073; }
.mxo-abox li.mxo-more::before { content: none; }
.mxo-add > summary { list-style: none; cursor: pointer; }
.mxo-add > summary::-webkit-details-marker { display: none; }
.mxo-add-forms { display: grid; gap: 10px; padding: 0 10px 12px; }
.mxo-add-forms form { border: 1px solid #DCE6EF; border-radius: 8px; padding: 10px 12px; background: #FAFCFE; }
.mxo-add-forms h3 { margin: 0 0 8px; font-size: 13px; }
.mxo-add-forms .mx-field { margin-bottom: 8px; }
.mxo-add-forms .mx-field label { font-size: 12px; margin-bottom: 3px; }
.mxo-add-forms input[type=text], .mxo-add-forms input[type=email], .mxo-add-forms select, .mxo-send-form input[type=email], .mxo-send-form select, .mxo-send-form textarea { padding: 6px 8px; font-size: 13px; border-radius: 6px; }
.mxo-add-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; align-items: center; }
.mxo-hint { font-size: 12px; color: #5E6E7E; margin: 8px 0 0; }
.mxo-or { text-align: center; margin: -2px 0 6px; font-size: 12px; color: #5E6E7E; }
.mxo-srow-body .mx-srow-body-foot { margin-top: 10px; }
.mxo-srow-body dl, .mxo-srow-body p { font-size: 13px; }
.mxo-snav { scroll-margin-top: 8px; }
.mxo-srow, .mxo-panel, .mxo-hero { scroll-margin-top: 10px; }

/* Layout container for owner pages: the original mx-* page parts inside the new shell. */
.mxo .mx-flash, .mxo .mx-errors { margin: 0 0 10px; }
.mxo-page { padding: 4px 0 6px; }
.mxo-page .mx-page-head { margin-bottom: 14px; }
.mxo-page .mx-page-head h1 { font-size: 24px; font-weight: 800; color: #0E1A33; }
.mxo .mx-card { border-radius: 10px; border-color: #D5E0EB; box-shadow: 0 1px 3px rgba(15,50,90,.07); }
.mxo .mx-btn { border-radius: 7px; }
.mxo .mx-btn-primary { background: linear-gradient(180deg, #1A80C4, #0E64A6); }
.mxo .mx-btn-primary:hover { background: linear-gradient(180deg, #1673B3, #0B5592); }
.mxo .mx-table th { background: #EEF3F8; color: #1C2B3B; font-weight: 700; }
.mxo h1, .mxo h2, .mxo h3 { color: #0E1A33; }
.mxo .mx-page-head h1 { font-weight: 700; font-size: 26px; }

/* Bell inside the dark nav bar */
.mxo-nav .mx-bell-btn { background: transparent; border: 0; color: #fff; width: 36px; height: 32px; box-shadow: none; }
.mxo-nav .mx-bell-count { top: -3px; right: -3px; }
.mxo-nav .mx-bell-btn:hover, .mxo-nav .mx-bell-btn[aria-expanded=true] { background: rgba(255,255,255,.16); color: #fff; border: 0; }
.mxo-nav .mx-bell-item a { border-bottom-color: #DCE6F2; }
.mxo-nav .mx-bell { margin-right: 4px; }
.mxo-nav .mx-bell-panel { top: 40px; }
@media (max-width: 860px) {
    .mxo-nav { position: relative; }
    .mxo-nav .mx-bell { position: static; }
    .mxo-nav .mx-bell-panel { position: absolute; left: 8px; right: 8px; top: calc(100% + 6px); width: auto; }
}

/* Photo, details, alerts and QR fit one row only in a wide middle column; otherwise alerts take their own row. */
@container (max-width: 820px) {
    .mxo-hero-top { grid-template-columns: 156px minmax(0, 1fr) 116px; }
    .mxo-alerts { grid-column: 1 / -1; grid-row: 2; grid-template-columns: 1fr 1fr; }
}

/* Burger (small screens) */
.mxo-burger { display: none; }

/* Tablet and phone */
@media (max-width: 1280px) {
    .mxo-profile { grid-template-columns: 184px minmax(0, 1fr); }
    .mxo-searchbar { grid-template-columns: 184px minmax(0, 1fr) auto; }
    .mxo-side { grid-column: 1 / -1; display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); align-items: start; }
    .mxo-send { grid-column: 1 / -1; }
}
@media (max-width: 1100px) {
    .mxo-tags, .mxo-header .mxo-divider { display: none; }
    .mxo-header { justify-content: space-between; }
    .mxo-navlinks a, .mxo-menu > summary { margin-right: 6px; padding: 0 12px; }
    .mxo-hero-top { grid-template-columns: 156px minmax(0, 1fr) 116px; }
    .mxo-alerts { grid-column: 1 / -1; grid-row: 2; grid-template-columns: 1fr 1fr; }
}
@media (max-width: 900px) {
    .mxo-profile { grid-template-columns: minmax(0, 1fr); }
    .mxo-snav { position: static; display: flex; overflow-x: auto; gap: 4px; padding: 6px; }
    .mxo-snav a { border: 1px solid #E1E9F1; border-radius: 7px; height: 34px; flex: none; }
    .mxo-snav a.is-active { margin-bottom: 0; }
    .mxo-burger { display: inline-grid; place-items: center; width: 36px; height: 32px; border-radius: 6px; color: #fff; cursor: pointer; }
    .mxo-nav { flex-wrap: wrap; height: auto; min-height: 44px; padding: 6px 12px; }
    .mxo-navlinks { display: none; width: 100%; order: 3; flex-direction: column; padding: 6px 0; }
    .mxo-navtoggle:checked ~ .mxo-navlinks { display: flex; }
    .mxo-navlinks a { margin: 0; height: 40px; }
    .mxo-searchbar { display: flex; flex-wrap: wrap; height: auto; padding: 10px 12px; gap: 10px; }
    .mxo-searchbar-title { display: none; }
    .mxo-search { flex: 1 1 100%; order: 2; }
    .mxo-newbtn { margin-left: 0; height: 34px; }
    .mxo-srow-head { grid-template-columns: 30px minmax(0, 1fr); padding: 6px 8px; }
    .mxo-srow-ticks { grid-column: 1 / -1; flex-wrap: wrap; row-gap: 6px; padding: 2px 0 4px 36px; }
    .mxo-footer { flex-wrap: wrap; height: auto; padding: 12px 16px; gap: 10px 20px; }
    .mxo-body { padding: 12px 12px 18px; }
    .mxo-page { padding: 2px 0; }
}
@media (max-width: 600px) {
    .mxo-header { padding: 0 12px; height: 56px; gap: 10px; }
    .mxo-divider { display: none; }
    .mxo-logo img { width: 36px; height: 36px; }
    .mxo-logo-name { font-size: 22px; }
    .mxo-date { font-size: 13px; }
    .mxo-date svg { width: 18px; height: 18px; }
    .mxo-hero-top { grid-template-columns: 110px minmax(0, 1fr); }
    .mxo-photo { width: 110px; height: 130px; }
    .mxo-qr { grid-column: 1 / -1; display: flex; align-items: center; gap: 12px; text-align: left; }
    .mxo-qr img { margin: 0; width: 80px; height: 80px; }
    .mxo-qr-link { flex: 1; min-width: 0; }
    .mxo-alerts { grid-template-columns: 1fr; }
    .mxo-actions .mxo-btn { flex: 1 1 calc(50% - 6px); }
    .mxo-actions .mxo-push { margin-left: 0; }
    .mxo-side { grid-template-columns: minmax(0, 1fr); }
    .mxo-ptable-wrap { overflow-x: auto; }
    .mxo-sendbtn { width: 100%; }
    .mxo-tick { width: 58px; }
}
</style>
