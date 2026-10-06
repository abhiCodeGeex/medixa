<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        // Legacy put the client's shortcut title and home-screen icons in every card's head
        // (views/mobile/template/head.php): the title, the iOS touch icon and startup image from
        // image 1, the Android icon from image 2. They are uploaded on My Account.
        $slClient = $profile->client;
        $slShortcutTitle = trim((string) ($slClient?->shortcut_title ?? ''));
        $slIconIos = $slClient?->shortcutIconUrl(1);
        $slIconAndroid = $slClient?->shortcutIconUrl(2);
    @endphp
    <title>{{ $slShortcutTitle !== '' ? $slShortcutTitle : $profile->name.' — ScanLink' }}</title>
    @if ($slIconIos)
        <link rel="apple-touch-icon" sizes="180x180" href="{{ $slIconIos }}">
        <link rel="apple-touch-startup-image" href="{{ $slIconIos }}">
        <link rel="shortcut icon" type="image/x-icon" href="{{ $slIconIos }}">
    @endif
    @if ($slIconAndroid)
        <link rel="icon" sizes="192x192" href="{{ $slIconAndroid }}">
    @endif
    <style>
        /* Legacy mobile page: plain white body, 12px #555755 base text. */
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; background: #fff; color: #555755; font-size: 12px; line-height: 22px; }
        /* Rich text authored before the font list was trimmed can still carry a face no phone
           has. Comic Sans is on neither iOS nor Android and its `cursive` fallback resolves to
           nothing dependable, so pin those runs to the page font. Matching the inline style is
           the only way to reach them — an inline declaration outranks any ordinary rule. */
        [style*="Comic Sans"], [style*="comic sans"],
        [style*="Lucida Sans Unicode"] { font-family: Arial, Helvetica, sans-serif !important; }
        /* Legacy insets: .wrapper margin 0 10px + .content-container padding 10px = ~20px each side. */
        .wrap { max-width: 640px; margin: 0 auto; padding: 0 10px; }
        /* Legacy content sits on plain white (card shadow intentionally omitted for a flat look). */
        .card { background: #fff; border-radius: 0; padding: 10px; box-shadow: none; margin-bottom: 0; }
        /* Keep every embedded image inside the mobile width and at its natural aspect ratio.
           (figure has a 40px browser default margin that otherwise insets images.) */
        img { max-width: 100%; height: auto; }
        figure { margin: 0 0 0.75rem; }
        a { color: #278b28; }
        /* Legacy MobileBottomText: label (bold) then value; block runs at 14px/22px. */
        .MobileBottomText { font-size: 14px; line-height: 22px; }
        .MobileBottomText h3 { margin: 0 0 7px 0; font-size: 1rem; font-weight: 700; color: #222; }
        .MobileBottomText p { margin: 0 0 7px 0; color: #555755; }
        h1 { color: #222; margin: 0 0 .5rem; font-size: 1.25rem; }
        h2 { font-size: 1.1rem; margin-top: .6rem; margin-bottom: .3rem; }
        .btn { display: inline-block; background: #008C00; color: #fff; padding: .6rem 1rem; border-radius: 8px; text-decoration: none; border: 0; cursor: pointer; margin: .25rem .25rem .25rem 0; }
        .btn-outline { background: #fff; color: #008C00; border: 1px solid #008C00; }
        /* Legacy View Map (.gray-mob-btn): solid grey button floated right. */
        .gray-mob-btn { display: inline-block; float: right; background: #808080; color: #fff !important; height: 40px; line-height: 40px; padding: 0 16px; border: 0; border-radius: 6px; font-weight: bold; text-decoration: none; }
        .gray-mob-btn:hover { background: #777; }
        /* Legacy WeblinkList / documentList tiles: full-width UPPERCASE bars, 6px radius,
           drop shadow, and a right-aligned arrow icon. The tile colour is applied inline
           via background-color so it never clears this arrow background-image. */
        .btn-weblink,
        .btn-document {
            display: block;
            width: 100%;
            box-sizing: border-box;
            color: #fff !important;
            font-weight: bold;
            font-size: 13px;
            line-height: 20px;
            text-transform: uppercase;
            padding: 17px 10px;
            margin: 5px 0;
            border-radius: 6px;
            box-shadow: 0 0 20px 0 rgba(0, 0, 0, 0.2);
            background-image: url('{{ asset('images/mobile-list-icon.png') }}');
            background-repeat: no-repeat;
            background-position: right center;
        }
        .btn-weblink a,
        .btn-document a { color: inherit; text-decoration: none; }
        /* Legacy shareNav-mob icons */
        .shareNav-mob {
            width: 100%;
            display: block;
            text-align: center;
            clear: both;
            margin: 1rem 0 0.5rem;
        }
        .shareNav-mob a {
            width: 48px;
            height: 48px;
            text-indent: -99999px;
            margin: 0 10px;
            display: inline-block;
            background-position: top left;
            background-repeat: no-repeat;
            background-size: 48px 48px;
        }
        .shareNav-mob a.shareFB { background-image: url('{{ asset('images/facebook-icon.jpg') }}'); }
        .shareNav-mob a.shareTWT { background-image: url('{{ asset('images/twitter-icon.jpg') }}'); }
        .shareNav-mob a.shareEML { background-image: url('{{ asset('images/email-grn-icon.jpg') }}'); }
        /* Themed dialog (shared slAlert/slConfirm look — same as the portal). */
        .sl-dialog-overlay {
            position: fixed; inset: 0; z-index: 10060; display: flex; align-items: center;
            justify-content: center; padding: 24px 16px; background: rgba(17, 24, 39, 0.55);
            backdrop-filter: blur(2px); box-sizing: border-box;
        }
        .sl-dialog-overlay[hidden] { display: none !important; }
        .sl-dialog {
            width: min(400px, 100%); background: #fff; border-radius: 14px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.3); padding: 22px 22px 18px; box-sizing: border-box;
        }
        .sl-dialog-msg { margin: 0 0 18px; font-size: 14.5px; line-height: 1.5; color: #1f2937; }
        .sl-dialog-actions { display: flex; justify-content: flex-end; gap: 10px; }
        .sl-dialog-btn { border: 0; border-radius: 9px; padding: 9px 20px; cursor: pointer; font-size: 13px; font-weight: 700; }
        .sl-dialog-btn--ghost { background: #f3f4f6; color: #374151; }
        .sl-dialog-btn--primary { background: #008C00; color: #fff; }
        /* Validation feedback: banner + per-question highlight (submission must never fail silently). */
        .sl-form-errors {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            border-left: 4px solid #dc2626;
            border-radius: 8px;
            color: #991b1b;
            padding: .7rem .85rem;
            margin: 0 0 .9rem;
            font-size: .92rem;
        }
        .sl-form-errors__hint { font-weight: 400; font-size: .8rem; margin-top: .25rem; color: #b45309; }
        .fb-q-error {
            border-left: 3px solid #dc2626;
            background: #fef7f7;
            border-radius: 6px;
            padding: .4rem .6rem .5rem;
        }
        .fb-q-error-msg { color: #dc2626; font-size: .8rem; font-weight: 700; margin-bottom: .1rem; }
        /* Form Submit: solid brand-green button, consistent with the rest of the form. */
        .frm_builder .submit-btn {
            display: inline-block;
            width: 100%;
            margin: .75rem 0 0;
            padding: .65rem 1rem;
            background: #008C00;
            color: #fff;
            border: 0;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s ease;
        }
        .frm_builder .submit-btn:hover { background: #00a300; }
        .frm_builder .submit-btn:disabled {
            opacity: .65;
            cursor: not-allowed;
            background: #6b7280;
        }
        /* Keep file inputs submittable across browsers (display:none + programmatic files can fail). */
        .sl-file-input-hidden {
            position: absolute;
            left: -9999px;
            width: 1px;
            height: 1px;
            opacity: 0.01;
            overflow: hidden;
        }
        /* Legacy mobile form submit progress (matches public/styles/style.css #progressbar). */
        #sl-form-progressbar {
            display: none;
            position: fixed;
            left: 50%;
            top: 45%;
            transform: translateX(-50%);
            z-index: 100050;
            width: min(290px, calc(100vw - 32px));
            box-sizing: border-box;
            background-color: #000;
            border-radius: 10px;
            color: #fff;
            opacity: .85;
            padding: 20px;
            text-align: center;
            line-height: 1.4;
            font-size: 14px;
            font-weight: 600;
            box-shadow: 0 8px 28px rgba(0, 0, 0, .35);
        }
        #sl-form-progressbar img { vertical-align: middle; margin-right: 6px; }
        body.sl-form-submitting { cursor: wait; }
        /* Legacy form rhythm is tight (.frm_builder 14px/25px, labels are inline text + <br>). */
        label { display: block; margin-top: .4rem; font-weight: 600; }
        input, textarea, select { width: 100%; padding: .4rem .5rem; margin-top: .2rem; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
        .frm_builder input[type="checkbox"],
        .frm_builder input[type="radio"] {
            width: auto;
            margin: 0 .35rem 0 0;
            padding: 0;
            border: 0;
            border-radius: 0;
            vertical-align: middle;
        }
        .notice { background: #e8f5e9; color: #1b5e20; padding: .75rem; border-radius: 8px; margin-bottom: 1rem; }
        .visitor-form { margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #eee; }
        /* Legacy .BannerImage: the company logo is a full-width banner at the top — centered,
           natural aspect, NO height cap (style.css .MobilePage .BannerImage img { max-width:100% }). */
        .logo-row { display: block; text-align: center; min-height: 50px; margin-bottom: .5rem; }
        .logo-row img { display: block; width: 100%; max-width: 100%; height: auto; margin: 0 auto .25rem; border-radius: 0; }
        .tile-grid { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .75rem; }
        /* Legacy gallery: uploaded pictures render as a single-row, horizontally-swipeable strip
           of thumbnails (Swiper) — each ≤250px wide / ≤166px tall, centered — NOT a full-width
           grid. (style.css .swiper-slide 280×300; img max-width:250px, max-height:166px.) */
        .gallery {
            display: flex;
            gap: 12px;
            margin-top: .75rem;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 6px;
        }
        .gallery figure {
            flex: 0 0 auto;
            width: 250px;
            max-width: 80vw;
            margin: 0;
            scroll-snap-align: center;
            text-align: center;
        }
        .gallery img {
            max-width: 100%;
            max-height: 166px;
            width: auto;
            height: auto;
            display: inline-block;
            border-radius: 0;
        }
        .video-wrap { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 8px; margin-top: .75rem; }
        .video-wrap iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0; }
        .checklist { list-style: none; padding: 0; margin: .75rem 0 0; }
        .checklist li { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .5rem 0; border-bottom: 1px solid #eee; }
        .checklist .done { color: #2e7d32; text-decoration: line-through; }
        .field-choice { margin-top: .35rem; display: flex; flex-direction: column; gap: .35rem; }
        .field-choice label {
            display: flex !important;
            align-items: flex-start;
            gap: .35rem;
            font-weight: 400 !important;
            margin-top: 0 !important;
            line-height: 1.35;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
        }
        .field-choice input[type="radio"],
        .field-choice input[type="checkbox"] {
            width: auto !important;
            margin: .15rem 0 0 !important;
            flex-shrink: 0;
        }
        .field-choice .choice-label {
            flex: 1;
            min-width: 0;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: normal;
        }
        .mandatory_field { color: #c00; font-size: .85rem; display: inline; }
        .field-grid { width: 100%; border-collapse: collapse; margin-top: .35rem; font-size: .875rem; }
        .field-grid th, .field-grid td { border: 1px solid #ddd; padding: .35rem .5rem; text-align: center; }
        .display-html { margin: .5rem 0; line-height: 1.5; }
        .form-link-btn { display: inline-block; padding: .55rem 1rem; border-radius: 8px; color: #fff; text-decoration: none; font-weight: 600; margin: .25rem 0; }
        .signature-wrap canvas { width: 100%; max-width: 320px; height: 120px; border: 1px dashed #ccc; border-radius: 6px; touch-action: none; }
        .mobile-footer { display: flex; justify-content: flex-end; padding: .25rem .15rem 0; }
        .mobile-footer img { max-height: 28px; width: auto; opacity: .85; }
        /* Location Function (type 19): text + Locate me (GPS) + View map. */
        .sl-loc-row { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; }
        .sl-loc-row .sl-loc-input { flex: 1 1 150px; min-width: 0; margin-top: 0; }
        .sl-loc-btn { display: inline-flex; align-items: center; gap: .3rem; padding: .5rem .7rem; border: 1px solid #008C00; border-radius: 6px; background: #fff; color: #008C00; font: inherit; font-size: .82rem; font-weight: 600; cursor: pointer; white-space: nowrap; }
        .sl-loc-btn:hover { background: #f0fbf0; }
        .sl-loc-btn[disabled] { opacity: .55; cursor: default; }
        .sl-loc-map { font-size: .82rem; color: #278b28; font-weight: 600; text-decoration: none; white-space: nowrap; }
        .sl-loc-map:hover { text-decoration: underline; }
        @if ($portalPreview ?? false)
        html, body { height: auto; min-height: 0; overflow-x: hidden; }
        body.portal-preview { background: #fff; margin: 0; width: 100%; }
        body.portal-preview .wrap { max-width: 100%; width: 100%; margin: 0; padding: 0.5rem 0.65rem 0.35rem; box-sizing: border-box; }
        body.portal-preview .card { border-radius: 0; box-shadow: none; padding: 0.5rem 0.35rem 0.25rem; margin: 0; width: 100%; box-sizing: border-box; }
        body.portal-preview h1 { font-size: 1.15rem; line-height: 1.25; margin-bottom: 0.35rem; color: #222; }
        body.portal-preview .MobileBottomText h3 { font-size: 0.95rem; }
        body.portal-preview p { margin: 0.35rem 0; font-size: 0.92rem; line-height: 1.35; }
        body.portal-preview .btn { font-size: 0.85rem; padding: 0.45rem 0.75rem; }
        body.portal-preview .frm_builder .submit-btn { font-size: 0.9rem; }
        body.portal-preview .mobile-footer { padding: 0.15rem 0.35rem 0.1rem; }
        body.portal-preview .mobile-footer img { max-height: 22px; }
        body.portal-preview h2:last-of-type,
        body.portal-preview .gallery { margin-bottom: 0; }
        body.portal-preview .card > :last-child { margin-bottom: 0 !important; }
        body.portal-preview input,
        body.portal-preview textarea,
        body.portal-preview select { width: 100%; max-width: 100%; box-sizing: border-box; }
        /* Keep the legacy thumbnail carousel in the narrow preview (smaller thumbs so they fit). */
        body.portal-preview .gallery figure { width: 190px; max-width: 78%; }
        body.portal-preview .gallery img { max-height: 130px; }
        @endif
    </style>
</head>
<body @class(['portal-preview' => $portalPreview ?? false])>
<div class="wrap">
    <div class="card">
        {{-- Legacy: a success popup with a green check + "Thank You / …submitted successfully". --}}
        @if (session('form_submitted'))
            <div class="success-popup" style="text-align:center;padding:1.5rem 1rem;margin-bottom:1rem;border:1px solid #cde9cd;background:#e8f5e9;border-radius:8px;">
                <svg width="46" height="46" viewBox="0 0 24 24" style="margin-bottom:.35rem;" aria-hidden="true">
                    <circle cx="12" cy="12" r="11" fill="#008C00"/>
                    <path d="M7 12.5l3.2 3.2L17 9" stroke="#fff" stroke-width="2.2" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <h2 style="margin:.15rem 0;color:#1b5e20;font-size:1.1rem;">Thank You</h2>
                <p style="margin:0;color:#1b5e20;">Your response has been submitted successfully</p>
            </div>
        @endif

        {{-- An attachment the server refused (PHP upload limit, unreadable file, disk error)
             is reported here. A submission must never look complete when a photo was lost. --}}
        @if (session('form_upload_warning'))
            <div style="padding:.9rem 1rem;margin-bottom:1rem;border:1px solid #f0c36d;background:#fff8e6;border-radius:8px;color:#7a5200;">
                <strong style="display:block;margin-bottom:.25rem;">Some attachments were not saved</strong>
                <ul style="margin:.2rem 0 .4rem 1.1rem;padding:0;font-size:.9rem;">
                    @foreach ((array) session('form_upload_warning') as $slUploadIssue)
                        <li>{{ $slUploadIssue }}</li>
                    @endforeach
                </ul>
                <span style="font-size:.85rem;">Everything else was submitted. Please re-submit the missing photos.</span>
            </div>
        @endif

        {{-- Legacy tiles_order: exhibit/voc render their content tiles in the user-saved order. --}}
        @php $slOrderedTileTypes = ['exhibit', 'voc']; @endphp

        {{-- Legacy mobile/index.php: outside the activation window the page shows only the logo. --}}
        @if ($withinActivationWindow ?? true)

        {{-- Legacy: "Display the code number at the top of mobile screen" shows a green header
             bar at the very top of the page — for EVERY profile type (incl. exhibit/voc). --}}
        @if ($profile->show_header)
            <div class="code-header-bar" style="background:#178a00;color:#fff;font-weight:700;font-size:1rem;line-height:1.3;padding:10px 12px;margin:-10px -10px 10px;">
                Profile No: {{ $profile->id }}
            </div>
        @endif

        @if (in_array($profile->typeSlug(), $slOrderedTileTypes, true))
            @include('scan.partials.ordered-tiles')
        @endif

        {{-- The current logo only — see the note in ordered-tiles. --}}
        @if (! in_array($profile->typeSlug(), $slOrderedTileTypes, true)
            && ($logoUrl = $publicMediaUrl($profile->logos->first()?->logo_name)))
            <div class="logo-row">
                <img src="{{ $logoUrl }}" alt="Company logo">
            </div>
        @endif

        @if ($profile->name_company && $profile->typeSlug() !== 'people' && ! $profile->show_header)
            <p class="text-sm" style="color:#555;margin:0 0 .5rem;">
                {{ $profile->name_company }}
            </p>
        @endif

        {{-- Video(s) render above the Words / description block (legacy parity). --}}
        @if ($profile->videos->isNotEmpty() && ! in_array($profile->typeSlug(), $slOrderedTileTypes, true))
            @foreach ($profile->videos as $video)
                @php
                    $embedUrl = $youtubeEmbedUrl((string) $video->video_name);
                    $vName = (string) $video->video_name;
                    // Legacy: a video_name that is a file (has an extension) is an uploaded clip.
                    $vFileUrl = (! $embedUrl && preg_match('/\.(mp4|m4v|mov|webm|ogg)$/i', $vName))
                        ? $publicMediaUrl(str_contains($vName, '/') ? $vName : 'images/video/'.$vName)
                        : null;
                @endphp
                @if ($embedUrl)
                    <div class="video-wrap">
                        <iframe src="{{ $embedUrl }}" allowfullscreen loading="lazy" title="{{ $video->title ?: 'YouTube video' }}"></iframe>
                    </div>
                @elseif ($vFileUrl)
                    <div class="video-wrap">
                        <video controls playsinline style="position:absolute;top:0;left:0;width:100%;height:100%;"><source src="{{ $vFileUrl }}"></video>
                    </div>
                @elseif (filled($vName))
                    <a class="btn" href="{{ $vName }}" target="_blank" rel="noopener">{{ $video->title ?: 'Watch video' }}</a>
                @endif
            @endforeach
        @endif

        {{-- Legacy mobile/index.php: only show Make/Model / Location name when profile name is set.
             Never fall back to form_title (that caused duplicate green+black titles).
             exhibit/voc render Words / Profile Information via the ordered-tiles partial. --}}
        @unless (in_array($profile->typeSlug(), $slOrderedTileTypes, true))
        <div class="MobileBottomText">
            {{-- Asset Words checkboxes only control whether the mobile heading is shown; content always displays when filled. --}}
            @php $slAsset = $profile->typeSlug() === 'asset'; @endphp
            @if (filled($profile->name))
                @if (! empty($nameHeading))
                    <h3>{{ $nameHeading }}</h3>
                @endif
                {{-- Legacy echoes name/notes as raw HTML (rich text), like description. --}}
                <p>{!! $profile->name !!}</p>
            @endif

            @if ($profile->typeSlug() === 'exhibit' && filled($profile->name2))
                <p>{{ $profile->name2 }}</p>
            @endif

            {{-- Legacy mobile/index.php: Position renders between Name and ID (people type). --}}
            @if (filled($profile->position))
                <h3>Position</h3>
                <p>{{ $profile->position }}</p>
            @endif

            @if ($profile->identification && ! in_array($profile->typeSlug(), ['asset', 'exhibit', 'voc'], true))
                <h3>{{ $profile->typeSlug() === 'plant' ? 'ID' : 'Identification' }}</h3>
                <p>{{ $profile->identification }}</p>
            @endif

            @if ($profile->serial_no && ! in_array($profile->typeSlug(), ['asset', 'exhibit', 'voc', 'product'], true))
                <h3>Serial No.</h3>
                <p>{{ $profile->serial_no }}</p>
            @endif

            @if ($profile->description)
                @php
                    $descPlain = trim(str_replace('&nbsp;', '', strip_tags((string) $profile->description)));
                    $slug = $profile->typeSlug();
                    $showDescHeading = match ($slug) {
                        'asset' => (bool) $profile->show_description,
                        'misc', 'exhibit', 'voc', 'code' => false,
                        default => true,
                    };
                @endphp
                @if ($descPlain !== '')
                    @if ($showDescHeading)
                        <h3>Description</h3>
                    @endif
                    <p>{!! $profile->description !!}</p>
                @endif
            @endif

            @if ($profile->typeSlug() === 'exhibit' && filled($profile->description2))
                @php $desc2Plain = trim(str_replace('&nbsp;', '', strip_tags((string) $profile->description2))); @endphp
                @if ($desc2Plain !== '')
                    <p>{!! $profile->description2 !!}</p>
                @endif
            @endif

            @if ($profile->typeSlug() === 'voc')
                @foreach ([
                    'voc_first_name' => 'First Name',
                    'voc_last_name' => 'Last Name',
                    'voc_address' => 'Address',
                    'voc_town' => 'Town',
                    'voc_state' => 'State/Territory',
                    'voc_phone' => 'Telephone No.',
                    'voc_dob' => 'Date of Birth',
                    'voc_known_allergies' => 'Known Allergies/Medical Conditions',
                    'voc_blood_type' => 'Blood Type',
                    'voc_next_of_kin' => 'Next of Kin',
                    'voc_contact_phone' => 'Contact Telephone No.',
                    'voc_employer' => 'Employer',
                    'voc_emp_address' => 'Address',
                    'voc_emp_town' => 'Town',
                    'voc_emp_state' => 'State/Territory',
                    'voc_emp_phone' => 'Telephone No.',
                ] as $vocField => $vocLabel)
                    @php
                        $vocValue = $profile->{$vocField};
                        if ($vocField === 'voc_dob' && $vocValue) {
                            $vocValue = $vocValue instanceof \Carbon\CarbonInterface
                                ? $vocValue->format('d/m/Y')
                                : $vocValue;
                        }
                    @endphp
                    @if (filled($vocValue) && (string) $vocValue !== '1970-01-01')
                        <h3>{{ $vocLabel }}</h3>
                        <p>{{ $vocValue }}</p>
                    @endif
                @endforeach
            @endif

            @if ($profile->address && $profile->typeSlug() !== 'voc')
                @if (! $slAsset || $profile->show_address)
                    <h3>Address</h3>
                @endif
                <p>{{ $profile->address }}</p>
                @if (in_array($profile->typeSlug(), ['location', 'asset'], true))
                    <p>&nbsp;<a class="gray-mob-btn" href="https://maps.google.com?q={{ urlencode($profile->address) }}" target="_blank" rel="noopener">View Map</a></p>
                    <div style="clear:both;"></div>
                @endif
            @endif

            @if ($profile->notes && ! in_array($profile->typeSlug(), ['asset', 'exhibit', 'voc', 'misc'], true))
                <h3>{{ $profile->typeSlug() === 'plant' ? 'Note' : 'Notes' }}</h3>
                <p>{!! $profile->notes !!}</p>
            @endif

            {{-- Legacy people mobile: Contact (name_company) renders after Notes, before Telephone. --}}
            @if ($profile->typeSlug() === 'people' && filled($profile->name_company))
                <h3>Contact</h3>
                <p>{{ $profile->name_company }}</p>
            @endif

            @if ($profile->telephone && $profile->typeSlug() !== 'voc')
                @if (! $slAsset || $profile->show_telephone)
                    <h3>Telephone</h3>
                @endif
                <p><a href="tel:{{ $profile->telephone }}">{{ $profile->telephone }}</a></p>
            @endif

            @if (filled($profile->mobile))
                @if (! $slAsset || $profile->show_mobile)
                    <h3>Mobile</h3>
                @endif
                <p><a href="tel:{{ $profile->mobile }}">{{ $profile->mobile }}</a></p>
            @endif

            @if (filled($profile->email))
                @if (! $slAsset || $profile->show_email)
                    <h3>Email</h3>
                @endif
                <p><a href="mailto:{{ $profile->email }}">{{ $profile->email }}</a></p>
            @endif

            @if (filled($profile->url) && $profile->typeSlug() !== 'code')
                @if (! $slAsset || $profile->show_url)
                    <h3>Website</h3>
                @endif
                <p><a href="{{ $profile->url }}" target="_blank" rel="noopener">{{ $profile->url }}</a></p>
            @endif

            {{-- Contacts added on the profile editor (people/companies associated with this code). --}}
            @if ($profile->contacts->isNotEmpty())
                <h3>Contacts</h3>
                @foreach ($profile->contacts as $contact)
                    <p>
                        {{ $contact->name_company }}
                        @if (filled($contact->telephone))
                            &middot; <a href="tel:{{ $contact->telephone }}">{{ $contact->telephone }}</a>
                        @endif
                    </p>
                @endforeach
            @endif
        </div>
        @endunless

        @if ($profile->checklistItems->isNotEmpty())
            <h2>Checklist</h2>
            <ul class="checklist">
                @foreach ($profile->checklistItems as $item)
                    <li>
                        <span class="{{ $item->datetime ? 'done' : '' }}">{{ $item->checklist_item }}</span>
                        @if ($item->datetime)
                            <form method="post" action="{{ route('scan.checklist.uncheck', [$clientUrl, $profile->id, $item->id]) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline" style="padding:.35rem .6rem;font-size:.85rem;">Uncheck</button>
                            </form>
                        @else
                            <form method="post" action="{{ route('scan.checklist.check', [$clientUrl, $profile->id, $item->id]) }}">
                                @csrf
                                <button type="submit" class="btn" style="padding:.35rem .6rem;font-size:.85rem;">Check</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- The Form Builder form. Exhibit and voc draw it at its tiles_order position (tile 12 / 8,
             see ordered-tiles - legacy exhibit_mobile.php and voc_mobile.php did the same);
             every other type keeps it here, after the checklist, where legacy mobile/index.php put it. --}}
        @if (! in_array(\App\Models\Profile::formBuilderTileId($profile->typeSlug()), $profile->mobileTileOrder(), true))
            @include('scan.partials.form-builder')
        @endif

        {{-- Legacy mobile order: Form → Gallery → Documents → Links → Share (mobile/index.php). --}}
        @if ($profile->pictures->isNotEmpty() && ! in_array($profile->typeSlug(), $slOrderedTileTypes, true))
            <div class="gallery" data-sl-gallery>
                @foreach ($profile->pictures as $picture)
                    @if ($picUrl = $publicMediaUrl($picture->picture_name))
                        <figure>
                            <img src="{{ $picUrl }}" alt="{{ $picture->txt_footer ?: 'Picture' }}"
                                 class="sl-gallery-img" style="cursor:pointer;"
                                 data-full="{{ $picUrl }}" data-caption="{{ $picture->txt_footer }}">
                            @if ($picture->txt_footer)
                                <figcaption style="font-size:.85rem;color:#666;margin-top:.25rem;">{{ $picture->txt_footer }}</figcaption>
                            @endif
                        </figure>
                    @endif
                @endforeach
            </div>
        @endif

        @if ($profile->documents->isNotEmpty() && ! in_array($profile->typeSlug(), $slOrderedTileTypes, true))
            <div class="tile-grid" style="display:block;">
                @foreach ($profile->documents as $document)
                    @if ($docUrl = $publicMediaUrl($document->doc_name))
                        @php
                            $docColor = trim((string) ($document->btn_color ?: '007A01'));
                            $docColor = str_starts_with($docColor, '#') ? $docColor : '#'.$docColor;
                            $docAlign = in_array($document->txt_align, ['left', 'center', 'right'], true)
                                ? $document->txt_align
                                : 'left';
                        @endphp
                        <a
                            class="btn btn-document"
                            href="{{ $docUrl }}"
                            target="_blank"
                            rel="noopener"
                            style="background-color:{{ $docColor }};text-align:{{ $docAlign }};"
                        >
                            {{ $document->name ?: 'Download document' }}
                        </a>
                    @endif
                @endforeach
            </div>
        @endif

        @php
            $visibleWeblinks = $profile->weblinks->filter(function ($weblink): bool {
                $enabled = $weblink->link_button === true
                    || $weblink->link_button === 1
                    || $weblink->link_button === '1';

                return $enabled && filled($weblink->link_button_url);
            });
        @endphp
        @if ($visibleWeblinks->isNotEmpty() && ! in_array($profile->typeSlug(), $slOrderedTileTypes, true))
            <div class="tile-grid" style="display:block;">
                @foreach ($visibleWeblinks as $weblink)
                    @php
                        $color = trim((string) ($weblink->link_button_color ?: '007A01'));
                        $color = str_starts_with($color, '#') ? $color : '#'.$color;
                        $align = in_array($weblink->link_button_align, ['left', 'center', 'right'], true)
                            ? $weblink->link_button_align
                            : 'left';
                    @endphp
                    <a
                        class="btn btn-weblink"
                        href="{{ $weblink->link_button_url }}"
                        target="_blank"
                        rel="noopener"
                        style="background-color:{{ $color }};text-align:{{ $align }};"
                    >
                        {{ $weblink->link_button_text ?: 'Open link' }}
                    </a>
                @endforeach
            </div>
        @endif

        @if ($profile->display_share_link && ! in_array($profile->typeSlug(), $slOrderedTileTypes, true))
            @php
                // Legacy: Facebook shares the live page URL; Twitter/Email use the short URL.
                $liveUrl = url('/'.$clientUrl.'/'.$profile->id);
                $shareUrl = filled($profile->shorturl) ? (string) $profile->shorturl : $liveUrl;
                $shareText = trim((string) ($profile->name ?: $profile->code_profile_name ?: 'ScanLink'));
            @endphp
            <div class="shareNav-mob">
                <a
                    class="shareFB"
                    href="https://www.facebook.com/share.php?u={{ urlencode($liveUrl) }}"
                    target="_blank"
                    rel="noopener"
                    title="Facebook"
                >Facebook</a>
                <a
                    class="shareTWT"
                    href="https://twitter.com/share?text={{ urlencode($shareText.'  '.$shareUrl) }}"
                    target="_blank"
                    rel="noopener"
                    title="Twitter"
                >Twitter</a>
                <a
                    class="shareEML"
                    href="mailto:?subject={{ rawurlencode('Visit this link') }}&body={{ rawurlencode('Hi, I found this information for you! Have a nice day :) : '.$shareUrl) }}"
                    target="_blank"
                    rel="noopener"
                    title="Email"
                >Email</a>
            </div>
        @endif

        {{-- Legacy: data collection is a popup shown over the content on load (name/surname/mobile/email). --}}
        @if ($needsVisitorInfo)
            @php
                $dcBtnText = filled($profile->data_collection_btn_text) ? $profile->data_collection_btn_text : 'Proceed';
                $dcBtnColor = trim((string) ($profile->data_collection_btn_color ?: ''));
                $dcBtnStyle = $dcBtnColor !== ''
                    ? 'background-color:'.(str_starts_with($dcBtnColor, '#') ? $dcBtnColor : '#'.$dcBtnColor).';'
                    : '';
            @endphp
            <div class="sl-dc-overlay" style="position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;display:flex;align-items:flex-start;justify-content:center;padding:2rem 1rem;overflow:auto;">
                <div style="background:#fff;border-radius:8px;max-width:380px;width:100%;padding:1.25rem;box-sizing:border-box;">
                    <p style="margin:0 0 .75rem;font-weight:600;">{{ $profile->data_collection_content ?: 'Register your mobile number to receive exclusive weekly offers.' }}</p>
                    <form method="post" action="{{ route('scan.visitor', [$clientUrl, $profile->id]) }}">
                        @csrf
                        {{-- Legacy: fields are required only in compulsory mode (set_up_compulsory);
                             in that mode every enabled field is required, incl. mobile. --}}
                        @if ($profile->data_collection_name)
                            <label>Name</label>
                            <input type="text" name="name" {{ $profile->set_up_compulsory ? 'required' : '' }}>
                        @endif
                        @if ($profile->data_collection_surname)
                            <label>Surname</label>
                            <input type="text" name="surname" {{ $profile->set_up_compulsory ? 'required' : '' }}>
                        @endif
                        @if ($profile->data_collection_mobile)
                            <label>Mobile Number</label>
                            <input type="text" name="mobile" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" title="Enter a valid 10 digit mobile phone number" {{ $profile->set_up_compulsory ? 'required' : '' }}>
                        @endif
                        @if ($profile->data_collection_email)
                            <label>Email Address</label>
                            <input type="email" name="email" maxlength="255" {{ $profile->set_up_compulsory ? 'required' : '' }}>
                        @endif
                        <p style="margin-top:1rem;text-align:center;"><button class="btn" type="submit" style="{{ $dcBtnStyle }}">{{ $dcBtnText }}</button></p>
                    </form>
                </div>
            </div>
        @endif

        @else
            {{-- Outside the activation window: legacy shows only the company logo. --}}
            @if ($profile->logos->isNotEmpty())
                <div class="logo-row">
                    @foreach ($profile->logos as $logo)
                        @if ($outLogoUrl = $publicMediaUrl($logo->logo_name))
                            <img src="{{ $outLogoUrl }}" alt="Company logo">
                        @endif
                    @endforeach
                </div>
            @endif
        @endif
    </div>

    @php
        $footerSrc = $profile->footerLogoUrl() ?: asset('images/PoweredbyScanLink.png');
    @endphp
    <footer class="mobile-footer">
        <figure style="margin:0;">
            <img src="{{ $footerSrc }}" alt="Powered by SCANLINK">
        </figure>
    </footer>
</div>

{{-- Gallery lightbox: click a gallery image to open it full-size with prev/next + autoplay. --}}
<div id="sl-lightbox" style="display:none;position:fixed;inset:0;z-index:100000;background:rgba(0,0,0,.9);align-items:center;justify-content:center;flex-direction:column;">
    <img id="sl-lightbox-img" src="" alt="" style="max-width:92vw;max-height:80vh;object-fit:contain;box-shadow:0 4px 30px rgba(0,0,0,.5);border-radius:4px;">
    <div id="sl-lightbox-caption" style="color:#fff;margin-top:12px;font-size:14px;text-align:center;max-width:92vw;"></div>
    <button type="button" id="sl-lb-close" aria-label="Close" style="position:absolute;top:14px;right:18px;background:none;border:0;color:#fff;font-size:34px;line-height:1;cursor:pointer;">&times;</button>
    <button type="button" id="sl-lb-prev" aria-label="Previous" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.15);border:0;color:#fff;font-size:28px;width:46px;height:46px;border-radius:50%;cursor:pointer;">&#8249;</button>
    <button type="button" id="sl-lb-next" aria-label="Next" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.15);border:0;color:#fff;font-size:28px;width:46px;height:46px;border-radius:50%;cursor:pointer;">&#8250;</button>
    <button type="button" id="sl-lb-play" style="position:absolute;bottom:16px;left:50%;transform:translateX(-50%);background:rgba(255,255,255,.15);border:0;color:#fff;font-size:13px;padding:8px 14px;border-radius:20px;cursor:pointer;">&#9654; Autoplay</button>
</div>
<script>
    (function () {
        var imgs = Array.prototype.slice.call(document.querySelectorAll('.sl-gallery-img'));
        if (! imgs.length) { return; }
        var lb = document.getElementById('sl-lightbox');
        var lbImg = document.getElementById('sl-lightbox-img');
        var lbCap = document.getElementById('sl-lightbox-caption');
        var playBtn = document.getElementById('sl-lb-play');
        var idx = 0, timer = null;
        function show(i) {
            idx = (i + imgs.length) % imgs.length;
            var el = imgs[idx];
            lbImg.src = el.getAttribute('data-full') || el.src;
            lbCap.textContent = el.getAttribute('data-caption') || '';
        }
        function stop() { if (timer) { clearInterval(timer); timer = null; playBtn.innerHTML = '&#9654; Autoplay'; } }
        function next() { show(idx + 1); }
        function prev() { show(idx - 1); }
        function open(i) { show(i); lb.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
        function close() { lb.style.display = 'none'; document.body.style.overflow = ''; stop(); }
        function play() { if (timer) { stop(); return; } timer = setInterval(next, 2500); playBtn.innerHTML = '&#10073;&#10073; Pause'; }
        imgs.forEach(function (el, i) { el.addEventListener('click', function () { open(i); }); });
        document.getElementById('sl-lb-close').addEventListener('click', close);
        document.getElementById('sl-lb-next').addEventListener('click', function () { stop(); next(); });
        document.getElementById('sl-lb-prev').addEventListener('click', function () { stop(); prev(); });
        playBtn.addEventListener('click', play);
        lb.addEventListener('click', function (e) { if (e.target === lb) { close(); } });
        document.addEventListener('keydown', function (e) {
            if (lb.style.display !== 'flex') { return; }
            if (e.key === 'Escape') { close(); }
            else if (e.key === 'ArrowRight') { stop(); next(); }
            else if (e.key === 'ArrowLeft') { stop(); prev(); }
        });
    })();
</script>

{{--
    Scan geolocation: attach the visitor's GPS (and IP-derived country/region/city, resolved
    server-side) to the scan row recorded on page load. Self-contained — posts back to this app
    instead of the external Galatech API. Suppressed for the editor preview and right after a
    form submit (legacy guarded on `$form_submit_success == ''`).
--}}
@if (! ($portalPreview ?? false)
    && request('ask_for_location') !== 'no'
    && ! session('form_submitted')
    && ! empty($scanHitId))
    <script>
        (function () {
            var ENDPOINT = @json(route('scan.geo', [$clientUrl, $profile->id]));
            var TOKEN = @json(csrf_token());
            var HITID = @json((int) $scanHitId);

            function send(lat, lng) {
                var body = 'scan_hit_id=' + encodeURIComponent(HITID)
                    + '&lat=' + encodeURIComponent(lat == null ? '' : lat)
                    + '&lng=' + encodeURIComponent(lng == null ? '' : lng)
                    + '&screensize=' + encodeURIComponent(window.screen ? (window.screen.width + 'x' + window.screen.height) : '');
                try {
                    fetch(ENDPOINT, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': TOKEN, 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: body,
                        keepalive: true,
                        credentials: 'same-origin'
                    }).catch(function () {});
                } catch (e) {}
            }

            function fire() {
                if (!navigator.geolocation) { send('', ''); return; }
                navigator.geolocation.getCurrentPosition(
                    function (p) { send(p.coords.latitude.toFixed(4), p.coords.longitude.toFixed(4)); },
                    function () { send('', ''); },
                    { enableHighAccuracy: true, timeout: 3000 }
                );
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', fire);
            } else {
                fire();
            }
        })();
    </script>
@endif
{{-- Themed slAlert/slConfirm (same dialog as the portal) for the visitor page. --}}
@include('filament.hooks.themed-dialog')
</body>
</html>
