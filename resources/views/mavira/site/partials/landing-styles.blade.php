{{-- Styles for the redesigned public pages (home, pricing, products, example). Loaded after site/partials/styles. --}}
<style>
    .mx-pub-main { --mv-ink: #0B1F55; --mv-aqua: #0A7FB0; }
    .mx-pub-main h1, .mx-pub-main h2, .mx-pub-main h3 { color: var(--mv-ink); }
    .mx-pub-main [id] { scroll-margin-top: 20px; }
    .mx-pub-main .mx-eyebrow { color: var(--mv-aqua); }
    .mx-pub-main .mx-btn-primary { background: linear-gradient(95deg, #0A84AC, #0B52CC); }
    .mx-pub-main .mx-btn-primary:hover { background: linear-gradient(95deg, #086E90, #0A44A8); }
    .mx-pub-main .mx-btn-outline { border: 1.5px solid #0B6FB8; color: var(--mv-ink); }
    .mx-pub-main .mx-btn-outline:hover { background: var(--mx-soft); }
    .mv-head { text-align: center; max-width: 700px; margin: 0 auto 32px; }
    .mv-head h2 { margin-bottom: 10px; }
    .mv-head p { color: #40557A; font-size: 17px; line-height: 1.55; margin: 0; }

    .mv-hero { position: relative; background: #EAF4FD; overflow: hidden; }
    .mv-hero-photo { position: absolute; inset: 0 0 0 auto; width: 60%; background: url('/images/mavira/site/hero.webp') 0 0 / cover no-repeat; -webkit-mask-image: linear-gradient(90deg, transparent, #000 24%); mask-image: linear-gradient(90deg, transparent, #000 24%); }
    .mv-hero .mx-wrap { position: relative; z-index: 2; display: flex; align-items: center; justify-content: space-between; gap: 30px; min-height: 510px; padding-top: 44px; padding-bottom: 92px; }
    .mv-hero-text { max-width: 570px; }
    .mv-hero h1 { font-size: clamp(32px, 3.500vw, 47px); line-height: 1.1; margin: 0 0 16px; letter-spacing: -.01em; }
    .mv-hero-text > p { font-size: 17px; line-height: 1.6; color: #2C4168; margin: 0; max-width: 480px; }
    .mv-ticks { display: flex; flex-wrap: wrap; gap: 10px 24px; margin: 24px 0 0; padding: 0; list-style: none; font-weight: 600; font-size: 15px; color: var(--mv-ink); }
    .mv-ticks li, .mv-checks li { display: flex; align-items: center; gap: 9px; }
    .mv-ticks .mv-ic, .mv-checks .mv-ic { color: var(--mv-aqua); stroke-width: 2.600; }
    .mv-hero-id { width: 300px; flex: none; background: #fff; border-radius: 20px; padding: 20px; box-shadow: 0 18px 44px rgba(11, 31, 85, .2); align-self: flex-end; }
    .mv-hero-id h2 { font-size: 18px; margin: 0 0 12px; }
    .mv-hero-id-row { display: flex; gap: 14px; align-items: center; font-size: 14px; line-height: 1.5; color: #2C4168; margin-bottom: 14px; }
    .mv-hero-id .mx-btn { width: 100%; }
    .mv-wave { position: absolute; left: 0; right: 0; bottom: -1px; width: 100%; height: 112px; z-index: 1; display: block; }

    .mv-grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px; }
    .mv-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; }
    .mv-box { background: #fff; border: 1px solid var(--mx-line); border-radius: 18px; padding: 24px; }
    .mv-round { width: 58px; height: 58px; border-radius: 50%; background: #DFF1FC; color: #0B62B5; display: flex; align-items: center; justify-content: center; font-size: 25px; }
    .mv-box h3, .mv-step h3 { font-size: 18px; margin: 14px 0 6px; }
    .mv-box p, .mv-step p { margin: 0; color: #40557A; line-height: 1.55; }
    .mv-steps { display: grid; grid-template-columns: 1fr 34px 1fr 34px 1fr 34px 1fr; gap: 12px; text-align: center; }
    .mv-step .mv-round { margin: 0 auto; }
    .mv-steps > .mv-ic { width: 28px; height: 28px; margin-top: 16px; color: #7C93BD; }

    .mv-feature { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1fr); border: 1px solid var(--mx-line); border-radius: 24px; overflow: hidden; background: #F1F8FE; }
    .mv-feature-pic { background: linear-gradient(150deg, #CFE8F8, #A9D3EE); display: flex; justify-content: center; padding: 40px 20px 0; }
    .mv-feature-text { padding: 46px 44px; align-self: center; }
    .mv-feature-text h2 { font-size: clamp(25px, 3vw, 34px); margin: 0 0 10px; }
    .mv-feature-text > p { color: #40557A; margin: 0 0 18px; font-size: 16px; }
    .mv-checks { list-style: none; padding: 0; margin: 0; }
    .mv-checks li { margin-bottom: 11px; font-weight: 500; color: #1D3360; }
    .mv-phone { width: 270px; background: #fff; border: 9px solid #10182B; border-bottom: 0; border-radius: 36px 36px 0 0; padding: 24px 18px 20px; text-align: center; box-shadow: 0 22px 50px rgba(11, 31, 85, .28); }
    .mv-phone .mv-phone-logo { height: 34px; margin: 0 auto 16px; display: block; }
    .mv-face { width: 86px; height: 86px; border-radius: 50%; object-fit: cover; display: block; margin: 0 auto 10px; }
    .mv-phone small { color: #40557A; display: block; }
    .mv-phone strong { color: var(--mv-ink); font-size: 18px; }
    .mv-phone ul { list-style: none; padding: 0; margin: 14px 0 0; text-align: left; }
    .mv-phone li { display: flex; align-items: center; gap: 10px; border-top: 1px solid var(--mx-line); padding: 11px 4px; font-weight: 600; font-size: 14px; color: var(--mv-ink); }
    .mv-phone li .mv-ic { color: #0B62B5; }

    .mv-product { margin: 0; }
    .mv-product img { width: 100%; aspect-ratio: 3 / 2; object-fit: cover; border-radius: 18px; border: 1px solid var(--mx-line); display: block; }
    .mv-product h3 { display: flex; align-items: center; gap: 9px; font-size: 18px; margin: 14px 0 5px; }
    .mv-product h3 .mv-ic { color: #0B62B5; }
    .mv-product p { margin: 0; color: #40557A; line-height: 1.55; }

    .mv-uses { background: linear-gradient(#E2F1FC, #F7FBFF); }
    .mv-grid-5 { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 16px; }
    .mv-use { background: #fff; border: 1px solid var(--mx-line); border-radius: 18px; overflow: hidden; }
    .mv-use img { width: 100%; aspect-ratio: 116 / 50; object-fit: cover; display: block; }
    .mv-use > div { padding: 0 16px 18px; }
    .mv-use .mv-round { width: 48px; height: 48px; font-size: 21px; margin-top: -24px; position: relative; background: #fff; box-shadow: 0 3px 10px rgba(11, 31, 85, .12); }
    .mv-use h3 { font-size: 16px; margin: 8px 0 5px; }
    .mv-use p { margin: 0; font-size: 14px; line-height: 1.5; color: #40557A; }

    .mv-action { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr); gap: 46px; align-items: center; }
    .mv-action h2 { font-size: clamp(25px, 3vw, 34px); }
    .mv-action p { color: #40557A; font-size: 16px; line-height: 1.6; margin: 0; }
    .mv-video { position: relative; display: block; border-radius: 20px; overflow: hidden; }
    .mv-video img { width: 100%; display: block; }
    /* Sits exactly over the play button that is part of the placeholder picture. */
    .mv-video span { position: absolute; left: 50%; top: 58.500%; transform: translate(-50%, -50%); width: 13%; aspect-ratio: 1; border-radius: 50%; background: #fff; color: #0B52CC; display: flex; align-items: center; justify-content: center; font-size: clamp(22px, 3vw, 36px); }

    .mv-sectors { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; }
    .mv-sector { border: 1px solid var(--mx-line); border-radius: 14px; padding: 16px 12px; display: flex; align-items: center; justify-content: center; gap: 10px; font-weight: 700; font-size: 14px; line-height: 1.25; color: #1D3360; }
    .mv-sector .mv-ic { font-size: 22px; }
    .mx-sec.mv-cta { padding-top: 0; }
    .mx-sec-soft + .mx-sec.mv-cta { padding-top: 64px; }
    .mv-band { background: linear-gradient(95deg, #0A3FA8, #0A86B4); border-radius: 22px; padding: 34px 44px; display: flex; align-items: center; justify-content: space-between; gap: 26px; flex-wrap: wrap; }
    .mx-pub-main .mv-band h2 { color: #fff; font-size: clamp(22px, 2.600vw, 29px); margin: 0 0 6px; max-width: 460px; }
    .mv-band p { color: #E2EEFB; margin: 0; }
    .mv-band .mx-actions { margin: 0; }
    .mx-btn-ghost { border: 1.500px solid #fff; color: #fff; }
    .mx-btn-ghost:hover { background: rgba(255, 255, 255, .14); }

    .mv-plans { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; align-items: stretch; }
    .mv-plan { background: #fff; border: 1px solid var(--mx-line); border-radius: 22px; padding: 30px 28px; display: flex; flex-direction: column; position: relative; }
    .mv-plan.is-main { border: 2px solid #0B62B5; box-shadow: 0 20px 46px rgba(11, 31, 85, .14); }
    .mv-plan-flag { position: absolute; top: -14px; left: 28px; background: #0B52CC; color: #fff; font-size: 12px; font-weight: 700; padding: 6px 14px; border-radius: 999px; }
    .mv-plan h2 { font-size: 23px; margin: 0 0 6px; }
    .mv-plan > p { margin: 0; color: #40557A; line-height: 1.5; min-height: 3em; }
    .mv-price { margin: 16px 0 20px; color: #40557A; font-size: 14px; }
    .mv-price strong { display: block; font-size: 44px; line-height: 1.1; color: var(--mv-ink); }
    .mv-plan h3 { font-size: 14px; margin: 0 0 12px; }
    .mv-plan .mv-checks { flex: 1; margin-bottom: 22px; }
    .mv-plan .mv-checks li { align-items: flex-start; }

    .mv-example { max-width: 620px; margin: 0 auto; }
    .mv-example-top { display: flex; align-items: center; gap: 18px; margin-bottom: 18px; }
    .mv-example-top .mv-face { margin: 0; flex: none; }
    .mv-example-top h2 { font-size: 25px; margin: 0; }
    .mv-example section { background: #fff; border: 1px solid var(--mx-line); border-radius: 16px; padding: 18px 20px; margin-bottom: 14px; }
    .mv-example section h3 { display: flex; align-items: center; gap: 10px; font-size: 17px; margin: 0 0 8px; }
    .mv-example section h3 .mv-ic { color: #0B62B5; }
    .mv-example section.is-alert { border-color: #F1B5B5; background: #FFF6F6; }
    .mv-example section.is-alert .mv-ic { color: var(--mx-danger); }
    .mv-example ul { margin: 0; padding-left: 20px; line-height: 1.7; color: #1D3360; }

    @media (max-width: 960px) {
        .mv-grid-4, .mv-grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .mv-grid-5, .mv-sectors { display: flex; flex-wrap: wrap; justify-content: center; }
        .mv-grid-5 > *, .mv-sectors > * { flex: 0 1 calc(33.333% - 12px); }
        .mv-plans { grid-template-columns: minmax(0, 480px); justify-content: center; gap: 30px; }
        .mv-plan > p { min-height: 0; }
        .mv-steps { grid-template-columns: 1fr 1fr; gap: 28px 20px; }
        .mv-steps > .mv-ic { display: none; }
        .mv-hero-photo { position: relative; inset: auto; width: 100%; height: clamp(270px, 46vw, 420px); background-position: 30% 8%; -webkit-mask-image: none; mask-image: none; }
        .mv-hero { display: flex; flex-direction: column; }
        .mv-hero .mx-wrap { order: -1; flex-direction: column; align-items: stretch; min-height: 0; padding-top: 34px; padding-bottom: 26px; width: 100%; }
        .mv-hero-id { width: 100%; align-self: stretch; box-shadow: 0 10px 26px rgba(11, 31, 85, .12); }
        .mv-wave { height: clamp(56px, 10vw, 90px); }
    }
    @media (max-width: 760px) {
        .mv-feature, .mv-action { grid-template-columns: minmax(0, 1fr); }
        .mv-feature-text { padding: 30px 22px; }
        .mv-band { padding: 28px 22px; }
    }
    @media (max-width: 520px) {
        .mv-grid-4, .mv-grid-3, .mv-steps { grid-template-columns: minmax(0, 1fr); }
        .mv-grid-5 > *, .mv-sectors > * { flex-basis: calc(50% - 8px); }
    }
</style>
