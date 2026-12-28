<x-filament-panels::page>
    {{-- Legacy Mavira Health create/edit: form left (500px), iPhone + Form Builder right (450px) --}}
    @php
        $previewData = $this->legacyPreviewData();
        // Keep class + styles in sync for create (?type=code) and edit (slag=code).
        $isUrlLinkCode = ! empty($previewData['isUrlLinkCode']) || request('type') === 'code';
        $isSurvey = ! empty($previewData['isSurvey']);
        $isVoc = ! empty($previewData['isVoc']);
        $isExhibit = ! empty($previewData['isExhibit']);
        $isMisc = ! empty($previewData['isMisc']);
        $isAsset = ! empty($previewData['isAsset']);
        // CKEditor bridge retired: all rich-text fields now use Filament's native RichEditor
        // (Livewire-first — reliable sync, survives morphs, instant load). Keeping the flag
        // false skips the 500KB ckeditor.js and the fragile orphan/re-init machinery below.
        // (The legacy Form Builder iframe has its own CKEditor and is unaffected.)
        $usesCkEditor = false;
        $editorClass = trim(
            ($isUrlLinkCode ? 'sl-profile-editor--code' : '')
            .' '.($isSurvey ? 'sl-profile-editor--survey' : '')
            .' '.($isVoc ? 'sl-profile-editor--voc' : '')
            .' '.($isExhibit ? 'sl-profile-editor--exhibit' : '')
            .' '.($isMisc ? 'sl-profile-editor--misc' : '')
            .' '.($isAsset ? 'sl-profile-editor--asset' : '')
        );
    @endphp

    <link rel="stylesheet" href="{{ asset('styles/style.css') }}?v=legacy-profile-39">
    <link rel="stylesheet" href="{{ asset('css/filament/scanlink-theme.css') }}?v=legacy-profile-47">

    @if ($isUrlLinkCode)
    {{-- URL Link (code) editor — create + edit must match. Inline so SPA re-applies. --}}
    <style>
        .sl-profile-editor.sl-profile-editor--code {
            width: 100% !important;
            max-width: 980px !important;
            margin: 4px auto 0 !important;
            overflow: visible !important;
            display: grid !important;
            grid-template-columns: minmax(0, 1fr) 280px !important;
            grid-template-areas: "form preview" !important;
            column-gap: 20px !important;
            align-items: start !important;
            row-gap: 12px !important;
        }
        .sl-profile-editor.sl-profile-editor--code .sl-add-form-left,
        .sl-profile-editor.sl-profile-editor--code .sl-add-form-right {
            width: auto !important;
            max-width: none !important;
            margin: 0 !important;
            background: #fff !important;
            border: 1px solid #e5e7eb !important;
            border-radius: 10px !important;
            padding: 10px 14px 12px !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .05) !important;
            box-sizing: border-box !important;
            overflow: visible !important;
        }
        .sl-profile-editor.sl-profile-editor--code .sl-add-form-left { grid-area: form !important; }
        .sl-profile-editor.sl-profile-editor--code .sl-add-form-right {
            grid-area: preview !important;
            width: 280px !important;
            max-width: 280px !important;
            padding: 0 !important;
            overflow: hidden !important;
        }

        /* Kill Filament section ring + legacy SectionTitleBox inset (create & edit). */
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-section,
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-sc-section,
        .sl-profile-editor--code .sl-add-form-left .fi-section,
        .sl-profile-editor--code .sl-add-form-left .fi-sc-section,
        .sl-profile-editor--code .sl-add-form-left .sl-code-url-form,
        .sl-profile-editor--code .sl-add-form-left .SectionTitleBox,
        .sl-profile-editor--code .sl-add-form-left .SectionTitleBoxCode {
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            background: transparent !important;
        }

        /* Tight vertical rhythm — beat theme gap/margin rules. */
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-section-content,
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-sc-section-content,
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-section-content-ctn,
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-sc-section-content-ctn,
        .sl-profile-editor--code .sl-add-form-left .fi-section-content,
        .sl-profile-editor--code .sl-add-form-left .fi-sc-section-content,
        .sl-profile-editor--code .sl-add-form-left .fi-section-content-ctn,
        .sl-profile-editor--code .sl-add-form-left .fi-sc-section-content-ctn {
            gap: 4px !important;
            padding: 0 !important;
            margin: 0 !important;
            row-gap: 4px !important;
        }
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-fo-field,
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-fo-field-wrp,
        .sl-profile-editor--code .sl-add-form-left .fi-fo-field,
        .sl-profile-editor--code .sl-add-form-left .fi-fo-field-wrp {
            margin: 0 0 2px !important;
            padding: 0 !important;
            gap: 2px !important;
            max-width: 100% !important;
        }
        .sl-profile-editor--code .sl-add-form-left .fi-input-wrp {
            max-width: 100% !important;
        }
        .sl-profile-editor--code .SectionTitleCode {
            font-size: 15px !important;
            margin: 0 0 4px !important;
            line-height: 1.25 !important;
            color: #111827 !important;
        }
        .sl-profile-editor--code .sl-add-form-left .fi-fo-field-wrp-label,
        .sl-profile-editor--code .sl-add-form-left .fi-fo-field-label,
        .sl-profile-editor--code .codelabel {
            font-size: 12px !important;
            font-weight: 600 !important;
            color: #4b5563 !important;
            line-height: 1.2 !important;
            margin: 0 !important;
        }
        .sl-profile-editor--code .sl-add-form-left textarea,
        .sl-profile-editor--code .sl-code-popup-message textarea {
            min-height: 48px !important;
            max-height: 64px !important;
        }

        /* Data-collection checkboxes — compact, no extra field chrome. */
        .sl-profile-editor--code .sl-code-dc-compulsory.fi-fo-field,
        .sl-profile-editor--code .sl-code-dc-compulsory {
            display: block !important;
            width: auto !important;
            max-width: none !important;
            margin: 0 0 2px !important;
            padding: 0 !important;
            gap: 0 !important;
        }
        .sl-profile-editor--code .sl-code-dc-compulsory .fi-fo-field-label-col,
        .sl-profile-editor--code .sl-code-dc-compulsory .fi-fo-field-label-ctn,
        .sl-profile-editor--code .sl-code-dc-compulsory .fi-fo-field-label,
        .sl-profile-editor--code .sl-code-dc-fields .fi-fo-field-label-col,
        .sl-profile-editor--code .sl-code-dc-fields .fi-fo-field-label-ctn,
        .sl-profile-editor--code .sl-code-dc-fields .fi-fo-field-label {
            display: inline-flex !important;
            flex-direction: row !important;
            align-items: center !important;
            gap: 6px !important;
            margin: 0 !important;
            padding: 0 !important;
            width: auto !important;
            max-width: none !important;
            min-height: 0 !important;
        }
        .sl-profile-editor--code .sl-code-dc-compulsory .fi-fo-field-content-col,
        .sl-profile-editor--code .sl-code-dc-fields .fi-fo-field-content-col {
            display: none !important;
        }
        .sl-profile-editor--code .sl-code-dc-compulsory .fi-fo-field-label-content,
        .sl-profile-editor--code .sl-code-dc-fields .fi-fo-field-label-content {
            display: inline !important;
            margin: 0 !important;
            padding: 0 !important;
            font-size: 12.5px !important;
            font-weight: 400 !important;
            color: #555755 !important;
            line-height: 1.2 !important;
            border: 0 !important;
            background: none !important;
        }
        .sl-profile-editor--code .sl-code-dc-compulsory .fi-checkbox-input,
        .sl-profile-editor--code .sl-code-dc-fields .fi-checkbox-input {
            display: inline-block !important;
            width: 15px !important;
            height: 15px !important;
            min-width: 15px !important;
            min-height: 15px !important;
            margin: 0 !important;
            padding: 0 !important;
            flex: 0 0 15px !important;
            appearance: auto !important;
            -webkit-appearance: checkbox !important;
            opacity: 1 !important;
            position: static !important;
        }
        .sl-profile-editor--code .sl-code-dc-fields,
        .sl-profile-editor--code .sl-code-dc-fields.fi-sc-flex {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            gap: 0 12px !important;
            margin: 0 0 2px !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: none !important;
        }
        .sl-profile-editor--code .sl-code-dc-fields > div,
        .sl-profile-editor--code .sl-code-dc-fields .fi-fo-field {
            display: inline-flex !important;
            align-items: center !important;
            width: auto !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            flex: 0 0 auto !important;
            gap: 0 !important;
        }

        .sl-profile-editor--code .fi-fo-radio .fi-fo-radio-options,
        .sl-profile-editor--code .sl-code-type-radios .fi-fo-radio-options,
        .sl-profile-editor--code .fi-fo-radio .fi-fo-radio-list,
        .sl-profile-editor--code .sl-code-type-radios .fi-radio-list {
            display: flex !important;
            flex-direction: row !important;
            gap: 14px !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            margin: 0 !important;
        }
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-checkbox,
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-radio,
        .sl-profile-editor--code .sl-add-form-left .fi-checkbox,
        .sl-profile-editor--code .sl-add-form-left .fi-radio {
            margin: 0 !important;
        }

        .sl-profile-editor--code .sl-code-colour-type-row,
        .sl-profile-editor--code .sl-code-colour-type-row.fi-grid {
            display: grid !important;
            grid-template-columns: minmax(140px, 1fr) auto !important;
            gap: 12px 16px !important;
            align-items: end !important;
            margin: 0 !important;
        }
        .sl-profile-editor--code .sl-code-colour-picker .fi-input-wrp {
            max-width: 220px !important;
        }

        .sl-profile-editor--code .sl-add-form-right .sl-qr-block,
        .sl-profile-editor--code .sl-add-form-right .code_preview_qr,
        .sl-profile-editor--code .sl-add-form-right .code_review { text-align: center !important; }
        .sl-profile-editor--code .sl-add-form-right .sl-qr-image { max-width: 100% !important; height: auto !important; }
        .sl-profile-editor--code .sl-legacy-preview-sidebar--code { padding: 0 !important; }
        .sl-profile-editor--code .sl-legacy-preview-sidebar--code .sl-code-preview-block {
            width: 100% !important; max-width: 100% !important; margin: 0 !important;
        }

        /* Compact centered SAVE — must beat full-width plant/location CTA rules. */
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-form-actions,
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-form-actions .fi-ac,
        .sl-profile-editor--code .sl-add-form-left .fi-form-actions,
        .sl-profile-editor--code .sl-add-form-left .fi-form-actions .fi-ac {
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            width: 100% !important;
            max-width: none !important;
            margin: 8px 0 0 !important;
            padding: 0 !important;
            text-align: center !important;
        }
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-form-actions .fi-btn,
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-form-actions .fi-btn.fi-color-primary,
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-form-actions button[type="submit"],
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-btn[type="submit"],
        .fi-page:has(.sl-profile-editor--code) .sl-add-form-left .fi-btn.fi-color-primary,
        .sl-profile-editor--code .sl-add-form-left .fi-form-actions .fi-btn,
        .sl-profile-editor--code .sl-add-form-left .fi-form-actions button[type="submit"] {
            display: inline-flex !important;
            width: auto !important;
            min-width: 110px !important;
            max-width: 140px !important;
            min-height: 0 !important;
            height: auto !important;
            margin: 0 auto !important;
            padding: 7px 22px !important;
            font-size: 13px !important;
            font-weight: 700 !important;
            line-height: 1.2 !important;
            flex: 0 0 auto !important;
            text-transform: uppercase !important;
        }

        /* Hide empty wrappers from dehydrated/hidden form fields so they don't add gaps. */
        .sl-profile-editor--code .sl-add-form-left .fi-fo-field:has(input[type="hidden"]):not(:has(input:not([type="hidden"]))),
        .sl-profile-editor--code .sl-add-form-left [style*="display: none"],
        .sl-profile-editor--code .sl-add-form-left .fi-hidden {
            display: none !important;
            margin: 0 !important;
            padding: 0 !important;
            height: 0 !important;
        }

        @media (max-width: 959px) {
            .sl-profile-editor.sl-profile-editor--code {
                grid-template-columns: minmax(0, 1fr) !important;
                grid-template-areas: "form" "preview" !important;
            }
            .sl-profile-editor.sl-profile-editor--code .sl-add-form-right {
                width: auto !important;
                max-width: none !important;
            }
        }
    </style>
    @endif

    {{-- Save without scrolling to the foot of a long form. Same action as the button down
         there, so validation and behaviour are identical; this one is only closer to hand. --}}
    <style>
        /* Save bar: sits above the first card, then follows the page down so a long form
           never has to be scrolled back to the top to save. */
        /* Filament puts a 32px gap between a page's header and its content. With the tabs
           directly above, that left the button marooned in a band of empty space - far
           further from the menu than from the card beneath it. Closed here so the button
           sits the same distance from both. */
        .fi-page:has(.sl-profile-editor) .fi-page-header-main-ctn {
            gap: 0 !important;
        }
        .sl-top-save {
            display: block;
            width: 100%;
            /* Matches the button exactly: any extra here reads as padding above it, which is
               what threw the spacing out. Still an explicit height, so the placeholder holds
               its ground when the inner copy is pinned and the page does not jump. */
            height: 30px;
            /* 11, not 12: the card contributes a pixel of its own, so this lands the gap below
               the button on exactly the 12px it has above it. */
            margin: 0 0 11px;
            box-sizing: border-box;
        }
        .sl-top-save__inner {
            display: flex;
            align-items: center;
            /* Sits against the right edge of the form card rather than over its middle. */
            justify-content: flex-end;
            width: 100%;
            height: 30px;
            box-sizing: border-box;
            border: 1px solid transparent;
            border-radius: 4px;
            transition: background-color .15s ease, box-shadow .15s ease, border-color .15s ease;
        }
        /* Off the top of the screen: lifted out of flow and pinned over the form column.
           .sl-top-save keeps its height, so nothing below shifts when that happens. */
        .sl-top-save__inner.is-floating {
            position: fixed;
            z-index: 40;
            /* Only wide enough to frame the button. Spanning the whole column put a bare white
               band across the page; the panel is there to lift the button off what is behind
               it, not to be a bar in its own right. */
            width: auto;
            /* height:auto so the padding is even on all four sides - the fixed height above
               squeezed the top and bottom down to a couple of pixels. */
            height: auto;
            padding: 8px;
            /* Pinned, left is set to the column's right edge, so the chip is pulled back by
               its own width to finish flush with it. */
            transform: translateX(-100%);
            background: rgba(255, 255, 255, .96);
            border-color: #e3e6ea;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .10);
            backdrop-filter: blur(2px);
        }
        /* Pinned, it sits over the page rather than in it, so it has to carry the panel colour
           of whichever theme is on - a white strip across a dark page reads as a glitch. */
        .dark .sl-top-save__inner.is-floating {
            background: rgba(17, 24, 39, .96);
            border-color: #374151;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .45);
        }
        .sl-top-save__btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 110px;
            max-width: 140px;
            padding: 7px 22px;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.2;
            text-transform: uppercase;
            border: 0;
            border-radius: 3px;
            background: #0B52CC;
            color: #fff;
            cursor: pointer;
            transition: opacity .15s ease, background-color .15s ease;
        }
        .sl-top-save__btn:hover:not(:disabled) {
            background: #0A44A8;
        }
        /* Off, not faded: a translucent green washed out against the panel behind it and read
           as a rendering fault rather than a button that is deliberately unavailable. */
        .sl-top-save__btn:disabled {
            background: #9aa0a6;
            color: #f3f4f6;
            opacity: 1;
            cursor: not-allowed;
        }
        /* Mandatory fields carry a red star. Filament prints one inside the field label,
           so that only needs colouring. */
        .sl-add-form-left .fi-fo-field-label-required-mark {
            color: #dc2626 !important;
            margin-left: 2px;
            font-size: 14px;
            line-height: 1;
        }
        /* Several legacy fields are declared hiddenLabel() - Code Profile Name among them -
           so Filament has nowhere to put the star and the field looks optional. Mark the
           section heading above it instead, which is the label a person actually reads. */
        .sl-add-form-left .sl-required-section > .fi-section-header .fi-section-header-heading::after,
        .sl-add-form-left .sl-required-section .fi-section-header-heading::after {
            content: " *";
            color: #dc2626;
            font-weight: 700;
        }
    </style>

    <script>
        /**
         * Top SAVE bar.
         *
         * Deliberately plain JS rather than an Alpine component. Livewire folds its own methods
         * into Alpine's expression scope and re-renders this corner of the page on every commit,
         * and between the two the button ended up bound to one component instance while the
         * click landed on another - the profile saved, but the button never reset. Delegated
         * listeners and a directly-set `disabled` do not care how often the node is replaced.
         */
        (function () {
            if (window.__slTopSave) { return; }
            window.__slTopSave = true;

            var OFFSET = 12;
            // Two sources, either of which arms SAVE:
            //  - the server's answer ($wire.profileIsDirty, TracksUnsavedProfileChanges): it
            //    compares everything SAVE persists with the last save, on every response, so
            //    a change can never be missed however it was made;
            //  - clientDirty, for edits the server has not heard of yet (a deferred field
            //    typed into, a section dragged) - so the button lights up at once.
            var clientDirty = false;
            var saving = false;
            var pendingSave = false;

            var bar = function () { return document.querySelector('.sl-top-save'); };
            var inner = function () { return document.querySelector('.sl-top-save__inner'); };
            var button = function () { return document.querySelector('.sl-top-save__btn'); };

            var editorComponent = function () {
                var btn = button();
                var root = btn && btn.closest('[wire\\:id]');
                if (! root || ! window.Livewire) { return null; }
                try { return window.Livewire.find(root.getAttribute('wire:id')); } catch (e) { return null; }
            };

            var serverDirty = function () {
                var c = editorComponent();
                try { return !! (c && c.get('profileIsDirty')); } catch (e) { return false; }
            };

            // Re-judge the button whenever the server's answer changes. The request hooks
            // below call refresh() as the response lands, but before Livewire has applied the
            // new profileIsDirty - so an edit that fires no input/change event and redraws
            // nothing (Filament's pop-up date picker: profile 6582) left SAVE disabled although
            // the server had said "changed". Ids, not a flag on the component: Livewire.find()
            // returns $wire, where setting a property would send it to the server.
            var watchedEditors = {};

            var watchServerDirty = function () {
                var c = editorComponent();

                if (! c || watchedEditors[c.id] || typeof c.$watch !== 'function') { return; }

                watchedEditors[c.id] = true;

                try {
                    c.$watch('profileIsDirty', function () { refresh(); });
                } catch (e) { watchedEditors[c.id] = false; }
            };

            // Controls that are not part of the profile: typing in them changes nothing SAVE
            // would persist. The server would say "clean" anyway; this just avoids lighting
            // the button up for a moment.
            var notAnEdit = function (el) {
                return !! el.closest('.sl-top-save, .sl-efm-overlay, .sl-efm-dialog');
            };

            // Anything inside the editor component counts - the Form Builder panel and the
            // web link / contact windows included - wherever the field happens to sit.
            var editorField = function (el) {
                var c = editorComponent();
                var root = c && document.querySelector('[wire\\:id="' + c.id + '"]');
                if (! root) { return false; }
                return root.contains(el) || !! el.closest('.fi-modal');
            };

            // Which required fields can hold the button back. The Form Builder's own required
            // inputs (recipients and the like) are validated by the builder, so they do not
            // block SAVE - but changing them does arm it (see editorField / serverDirty).
            var ownField = function (el) {
                return !! el.closest('.sl-add-form-left') && ! el.closest('.sl-form-builder-panel');
            };

            // Filament puts the real HTML required attribute on the control, and re-renders it
            // whenever a conditional required() changes its mind, so this stays right without
            // the page having to list its own fields.
            var requiredControls = function () {
                return Array.prototype.filter.call(
                    document.querySelectorAll(
                        '.sl-add-form-left input[required], .sl-add-form-left select[required], .sl-add-form-left textarea[required]'
                    ),
                    function (el) {
                        return el.type !== 'hidden' && el.offsetParent !== null && ownField(el);
                    }
                );
            };

            var filled = function (el) {
                if (el.type === 'checkbox') { return el.checked; }

                if (el.type === 'radio') {
                    var group = el.form
                        ? el.form.querySelectorAll('input[type=radio][name="' + el.name + '"]')
                        : [el];

                    return Array.prototype.some.call(group, function (r) { return r.checked; });
                }

                return String(el.value || '').trim() !== '';
            };

            // A field declared hiddenLabel() has nowhere to show Filament's star, so the star
            // goes on the section heading a person actually reads instead.
            var markRequiredSections = function () {
                Array.prototype.forEach.call(
                    document.querySelectorAll('.sl-add-form-left .sl-required-section'),
                    function (el) { el.classList.remove('sl-required-section'); }
                );

                requiredControls().forEach(function (el) {
                    var field = el.closest('.fi-fo-field-wrp, .fi-fo-field');
                    var visibleLabel = field
                        ? field.querySelector('.fi-fo-field-label:not(.fi-sr-only)')
                        : null;

                    // Filament already stars a field whose label is on show.
                    if (visibleLabel) { return; }

                    var section = el.closest('.fi-section');

                    if (section) { section.classList.add('sl-required-section'); }
                });
            };

            var refresh = function () {
                var btn = button();

                if (! btn) { return; }

                markRequiredSections();

                btn.disabled = saving || ! (clientDirty || serverDirty()) || ! requiredControls().every(filled);
            };

            /**
             * The form is clean again.
             *
             * Called from whichever signal turns up first - the call promise, or the morph that
             * follows the save. Neither proved dependable on its own here, and running twice
             * costs nothing.
             */
            var settle = function () {
                pendingSave = false;

                // After the morph, so the re-rendered form is not read as a fresh edit.
                setTimeout(function () {
                    clientDirty = false;
                    saving = false;
                    refresh();
                }, 120);
            };

            // Pinned only once its resting place has gone off the top of the screen. The pinned
            // copy still has to line up with the form column rather than the window, and that
            // column is a different width per profile type.
            var reposition = function () {
                var anchor = bar();
                var box = inner();
                var column = document.querySelector('.sl-add-form-left');

                if (! anchor || ! box || ! column) { return; }

                if (anchor.getBoundingClientRect().top >= OFFSET) {
                    box.classList.remove('is-floating');
                    box.style.left = '';
                    box.style.top = '';

                    return;
                }

                var rect = column.getBoundingClientRect();

                // Pinned flush with the form column's right edge and shrink-wrapped, so it
                // reads as a button on a card rather than a white bar across the page.
                box.classList.add('is-floating');
                box.style.left = Math.round(rect.right) + 'px';
                box.style.top = OFFSET + 'px';
            };

            var editSeq = 0;

            var markEdited = function () {
                editSeq++;
                clientDirty = true;
                refresh();
            };

            var onEdit = function (e) {
                if (! e.target || ! e.target.closest || notAnEdit(e.target) || ! editorField(e.target)) { return; }

                markEdited();
            };

            document.addEventListener('input', onEdit, true);
            document.addEventListener('change', onEdit, true);

            // Edits that fire no input/change of their own announce themselves (the section
            // drag in legacy-tile-reorder).
            document.addEventListener('sl-profile-edited', markEdited);

            // The Form Builder questions live in a same-origin iframe whose events never
            // reach this document. Listen inside it: a typed field, or any write request the
            // builder sends (add / edit / delete / reorder an element), is an edit. The server
            // sees the changed question set on the next response either way.
            // Only the person's own actions count. The builder fires change events and write
            // requests of its own while it loads - and it reloads after every save - which
            // would re-light SAVE the moment it had gone off. A request counts when it follows
            // a click or key press inside the builder (a drop or a dialog's OK can take a few
            // seconds to send).
            var watchFormBuilderFrame = function (frame) {
                try {
                    var win = frame.contentWindow;
                    var doc = frame.contentDocument;
                    if (! win || ! doc || doc.__slWatched) { return; }
                    doc.__slWatched = true;
                    var lastUserAction = 0;
                    var noteUser = function (e) { if (e.isTrusted) { lastUserAction = Date.now(); } };
                    doc.addEventListener('pointerdown', noteUser, true);
                    doc.addEventListener('keydown', noteUser, true);
                    var onFrameEdit = function (e) { if (e.isTrusted) { markEdited(); } };
                    doc.addEventListener('input', onFrameEdit, true);
                    doc.addEventListener('change', onFrameEdit, true);
                    if (win.jQuery) {
                        // On completion, not on send: the question is in the database by then,
                        // so the next editor request is certain to see it.
                        win.jQuery(doc).ajaxComplete(function (event, xhr, options) {
                            var write = String((options && options.type) || 'GET').toUpperCase() !== 'GET';
                            if (write && Date.now() - lastUserAction < 10000) { markEdited(); }
                        });
                    }
                } catch (e) { /* cross-origin: the server answer still covers it */ }
            };

            var watchFormBuilderFrames = function () {
                Array.prototype.forEach.call(
                    document.querySelectorAll('.sl-form-builder-panel iframe, #iframe_frm_builder'),
                    function (frame) {
                        watchFormBuilderFrame(frame);
                        if (! frame.__slLoadWatched) {
                            frame.__slLoadWatched = true;
                            frame.addEventListener('load', function () { watchFormBuilderFrame(frame); });
                        }
                    }
                );
            };

            var submit = function () {
                // Judged from our own state, not from btn.disabled: a morph can re-apply the
                // server's disabled attribute a moment before the click lands, and we would
                // then turn away a button the person can plainly see is live.
                if (saving || ! (clientDirty || serverDirty()) || ! requiredControls().every(filled)) { return; }

                var btn = button();
                var root = btn && btn.closest('[wire\\:id]');

                if (! root || ! window.Livewire) { return; }

                saving = true;
                pendingSave = true;
                refresh();

                Promise.resolve(window.Livewire.find(root.getAttribute('wire:id')).call('save'))
                    .then(function () { settle(); })
                    .catch(function () {
                        // Validation refused it: leave the change pending so it can be
                        // corrected and sent again.
                        pendingSave = false;
                        saving = false;
                        refresh();
                    });
            };

            // Bound straight to the button rather than delegated from document: a click on it
            // never reached a document-level listener on this page, so the bar never knew its
            // own button had been pressed. Assigning onclick is idempotent, so re-running this
            // after a morph cannot stack handlers up.
            var bind = function () {
                var btn = button();

                if (btn) { btn.onclick = submit; }
            };

            window.addEventListener('scroll', reposition, { passive: true });
            window.addEventListener('resize', reposition);

            var booted = false;

            var boot = function () {
                // Called from several entry points because the order is not guaranteed: Livewire
                // can be on window before its hook API is, and bailing out once left the button
                // with nothing listening for the save to come back.
                if (booted || ! window.Livewire || ! window.Livewire.hook) { return; }

                booted = true;

                watchServerDirty();

                // Fields appear and disappear as the form reacts, and a morph re-renders the
                // button from server markup, so both need re-judging afterwards.
                // morph.updated fires once per patched NODE - well over a thousand times when a
                // big section re-renders - and refresh() reads layout (offsetParent) on every
                // required field. Run the lot once per frame, or a re-render froze the page
                // for seconds.
                var morphFrame = null;

                window.Livewire.hook('morph.updated', function () {
                    if (morphFrame) { return; }

                    morphFrame = requestAnimationFrame(function () {
                        morphFrame = null;

                        // Only a save settles the form. This page morphs on its own all the
                        // time - the phone preview re-renders 450ms after every keystroke and
                        // the Header fields are live - and settling on those cleared `dirty`
                        // while the edits were still unsaved, so the button went dead under
                        // the person's hands.
                        if (pendingSave) { settle(); }

                        watchServerDirty();
                        bind();
                        refresh();
                        reposition();
                        watchFormBuilderFrames();
                    });
                });

                // Livewire 4's message interceptor: its onSuccess fires for every response.
                // (The older `commit` hook's succeed() only runs on some renders, so it missed
                // saves - that is why SAVE never went back to disabled.)
                var onEditorMessage = function (componentId, onSuccess, onFailure) {
                    var editor = editorComponent();

                    if (! editor || componentId !== editor.id) {
                        return;
                    }

                    var sentAt = editSeq;

                    onSuccess(function () {
                        setTimeout(function () {
                            if (editSeq === sentAt) { clientDirty = false; }
                            saving = false;
                            pendingSave = false;
                            refresh();
                        }, 0);
                    });

                    onFailure(function () {
                        pendingSave = false;
                        saving = false;
                        refresh();
                    });
                };

                if (typeof window.Livewire.interceptMessage === 'function') {
                    window.Livewire.interceptMessage(function (m) {
                        onEditorMessage(
                            m.message && m.message.component && m.message.component.id,
                            m.onSuccess,
                            function (cb) { m.onError(cb); if (m.onCancel) { m.onCancel(cb); } }
                        );
                    });

                    return;
                }

                window.Livewire.hook('commit', function (payload) {
                    var editor = editorComponent();

                    if (! editor || ! payload.component || payload.component.id !== editor.id) {
                        return;
                    }

                    // Every request to the editor carries all of its pending edits, so once one
                    // sent after the last local edit comes back, the server's answer covers
                    // everything and the local flag can go. This is what turns SAVE off after
                    // a save - whoever sent it (this button, or legacy-form-builder-assets,
                    // which takes over the click to sync the Form Builder first) - without
                    // having to recognise the save itself: Livewire 4 runs this hook before
                    // the call list is filled in, so "was it a save?" cannot be read here.
                    // An edit made while the request is in flight bumps the counter and keeps
                    // the flag, as it should. Partial renders and islands included.
                    var sentAt = editSeq;

                    payload.succeed(function () {
                        setTimeout(function () {
                            if (editSeq === sentAt) { clientDirty = false; }
                            saving = false;
                            pendingSave = false;
                            refresh();
                        }, 0);
                    });

                    payload.fail(function () {
                        // Refused (validation, network): the edits are still pending.
                        pendingSave = false;
                        saving = false;
                        refresh();
                    });
                });
            };

            document.addEventListener('livewire:init', boot);
            document.addEventListener('livewire:initialized', boot);
            document.addEventListener('DOMContentLoaded', boot);
            boot();

            // Belt and braces: the events above fire in an order that varies with how the page
            // was reached, and a missed registration leaves the button unable to settle.
            var waiting = setInterval(function () {
                boot();

                if (booted) { clearInterval(waiting); }
            }, 200);

            setTimeout(function () { clearInterval(waiting); }, 15000);

            // The portal is an SPA panel: navigating swaps the page without reloading. The
            // Livewire hooks above are global and stay registered (registering them again on
            // every visit stacked duplicate handlers), so only this page's state is reset.
            document.addEventListener('livewire:navigated', function () {
                boot();
                watchServerDirty();

                clientDirty = false;
                saving = false;
                pendingSave = false;
                bind();
                refresh();
                reposition();
                watchFormBuilderFrames();
            });

            bind();
            refresh();
            reposition();
            watchFormBuilderFrames();
        })();
    </script>

    <div class="scanlink-container sl-profile-editor clearfix {{ $editorClass }}">
        {{-- DOM order matches legacy: right column first, left second --}}
        <section class="add-form-right sl-add-form-right {{ $isUrlLinkCode ? 'add-form-right-code' : '' }}">
            @include('filament.portal.profiles.legacy-preview-sidebar', $previewData)
        </section>

        <section class="add-form-left sl-add-form-left {{ $isSurvey ? 'sl-add-form-left--survey' : '' }}">
            {{-- wire:ignore so a morph never swaps this node out from under a click: the bar is
                 driven entirely by the script below and has nothing for Livewire to update. --}}
            <div class="sl-top-save" wire:ignore>
                <div class="sl-top-save__inner">
                    {{-- Starts disabled: a morph re-renders this from the server, and the page
                         should never come back with a live button over an unchanged form. --}}
                    <button type="button" class="sl-top-save__btn" disabled>SAVE</button>
                </div>
            </div>

            {{ $this->content }}

            {{-- Legacy survey/index.php put Form Builder under the form on the LEFT. Its Save
                 went with it, but every type now carries the one at the top of the page that
                 follows you down as you scroll, so a second button at the foot of a survey was
                 the only place left where two SAVEs sat on one screen. --}}
            @if ($isSurvey)
                @include('filament.portal.profiles.legacy-form-builder-panel', array_merge($previewData, [
                    'formBuilderHelpVideo' => 'https://www.youtube.com/embed/CfLEhcgvgrA?rel=0',
                    'formBuilderPanelClass' => 'sl-survey-form-builder',
                ]))
            @endif
        </section>
    </div>

    @if ($showFormBuilderOrderSuccess)
        <div
            class="sl-fb-order-success-overlay"
            role="dialog"
            aria-modal="true"
            aria-labelledby="sl-fb-order-success-title"
            wire:key="fb-order-success-modal"
        >
            <div class="sl-fb-order-success-dialog">
                <p class="sl-fb-order-success-body">
                    <span id="sl-fb-order-success-title" class="nearly-done-title">Thank you for your order.</span>
                    <br><br>
                    The form builder function is now activated<br>
                    for this code profile.
                    <br><br>
                    <button
                        type="button"
                        class="green-btn sl-fb-order-success-ok"
                        wire:click="closeFormBuilderOrderSuccess"
                    >OK</button>
                </p>
            </div>
        </div>
    @endif

    @if ($usesCkEditor)
        <script src="{{ asset('ckeditor/ckeditor.js') }}"></script>
        <style>
            .sl-profile-editor--voc .cke,
            .sl-profile-editor--exhibit .cke,
            .sl-profile-editor--misc .cke,
            .sl-profile-editor--asset .cke {
                max-width: 456px !important;
                margin: 4px 0 10px !important;
            }
            .sl-profile-editor--voc .cke_chrome,
            .sl-profile-editor--exhibit .cke_chrome,
            .sl-profile-editor--misc .cke_chrome,
            .sl-profile-editor--asset .cke_chrome {
                border: 1px solid #ccc !important;
                visibility: visible !important;
            }
            .sl-profile-editor--voc textarea.sl-ckeditor,
            .sl-profile-editor--exhibit textarea.sl-ckeditor,
            .sl-profile-editor--misc textarea.sl-ckeditor,
            .sl-profile-editor--asset textarea.sl-ckeditor {
                min-height: 80px !important;
                max-width: 456px !important;
            }
            .sl-profile-editor--exhibit,
            .sl-profile-editor--misc {
                overflow: visible !important;
            }
        </style>
        <script>
            (function () {
                function syncEditorsToTextareas() {
                    if (typeof CKEDITOR === 'undefined') {
                        return;
                    }
                    Object.keys(CKEDITOR.instances || {}).forEach(function (name) {
                        try {
                            var inst = CKEDITOR.instances[name];
                            var el = inst.element && inst.element.$;
                            // Never sync from an editor whose element Livewire replaced —
                            // updateElement() would write stale/empty content over the value.
                            if (! el || ! el.isConnected) {
                                return;
                            }
                            inst.updateElement();
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                            el.dispatchEvent(new Event('change', { bubbles: true }));
                            el.dispatchEvent(new FocusEvent('blur'));
                        } catch (e) {}
                    });
                }

                // Livewire morphs replace the textarea DOM but leave the CKEditor instance
                // registered. That orphaned instance blocks re-init (looks like a plain box)
                // and clears the field on save. Destroy instances whose element is detached
                // so initLegacyCkEditors can attach a fresh editor to the new DOM.
                function destroyOrphanedEditors() {
                    if (typeof CKEDITOR === 'undefined') {
                        return;
                    }
                    Object.keys(CKEDITOR.instances || {}).forEach(function (name) {
                        try {
                            var inst = CKEDITOR.instances[name];
                            var el = inst.element && inst.element.$;
                            if (! el || ! el.isConnected) {
                                inst.destroy(true);
                            }
                        } catch (e) {
                            try { delete CKEDITOR.instances[name]; } catch (e2) {}
                        }
                    });
                }

                function applyCkTheme(editor) {
                    try {
                        var doc = editor && editor.document && editor.document.$;
                        if (! doc) {
                            return;
                        }
                        var head = doc.head || doc.getElementsByTagName('head')[0];
                        if (! head) {
                            return;
                        }
                        var style = doc.getElementById('sl-ck-theme');
                        if (! style) {
                            style = doc.createElement('style');
                            style.id = 'sl-ck-theme';
                            head.appendChild(style);
                        }
                        style.textContent = document.documentElement.classList.contains('dark')
                            ? 'html,body{background:#111827 !important;color:#e5e7eb !important;}'
                            : '';
                    } catch (e) { /* cross-origin or not ready — ignore */ }
                }

                function applyCkThemeAll() {
                    if (typeof CKEDITOR === 'undefined') {
                        return;
                    }
                    Object.keys(CKEDITOR.instances || {}).forEach(function (name) {
                        applyCkTheme(CKEDITOR.instances[name]);
                    });
                }

                if (! window.__slCkThemeObserver) {
                    window.__slCkThemeObserver = new MutationObserver(applyCkThemeAll);
                    window.__slCkThemeObserver.observe(document.documentElement, {
                        attributes: true,
                        attributeFilter: ['class'],
                    });
                }

                function initLegacyCkEditors() {
                    if (typeof CKEDITOR === 'undefined') {
                        return;
                    }
                    destroyOrphanedEditors();
                    document.querySelectorAll('textarea.sl-ckeditor').forEach(function (el) {
                        if (! el.id) {
                            el.id = 'sl_ck_' + Math.random().toString(36).slice(2, 10);
                        }
                        if (CKEDITOR.instances[el.id]) {
                            return;
                        }
                        var toolbar = el.getAttribute('data-ck-toolbar') || 'MyToolbar';
                        var editor = CKEDITOR.replace(el.id, {
                            toolbar: toolbar,
                            enterMode: CKEDITOR.ENTER_BR,
                            height: 120,
                            width: '100%'
                        });
                        // Dark mode: CKEditor's editing area is an iframe, so its
                        // body background can't be themed from the page stylesheet.
                        // Inject a style into the (same-origin) iframe instead.
                        editor.on('instanceReady', function () {
                            applyCkTheme(editor);
                        });
                        editor.on('change', function () {
                            editor.updateElement();
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                            el.dispatchEvent(new Event('change', { bubbles: true }));
                            el.dispatchEvent(new FocusEvent('blur'));
                        });
                        editor.on('blur', function () {
                            editor.updateElement();
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                            el.dispatchEvent(new Event('change', { bubbles: true }));
                            el.dispatchEvent(new FocusEvent('blur'));
                        });
                    });
                }

                function boot() {
                    initLegacyCkEditors();
                    setTimeout(initLegacyCkEditors, 400);
                    setTimeout(initLegacyCkEditors, 1200);
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', boot);
                } else {
                    boot();
                }

                document.addEventListener('livewire:navigated', boot);
                document.addEventListener('livewire:init', function () {
                    Livewire.hook('commit', function ({ succeed }) {
                        syncEditorsToTextareas();
                        succeed(function () {
                            setTimeout(initLegacyCkEditors, 50);
                        });
                    });
                });

                document.addEventListener('click', function (e) {
                    if (e.target.closest('button[type="submit"], .fi-btn[type="submit"], [wire\\:click="save"]')) {
                        syncEditorsToTextareas();
                    }
                }, true);
            })();
        </script>
    @endif

    @if ($isExhibit || $isVoc)
        @include('filament.portal.profiles.legacy-tile-reorder')
    @endif

    {{-- Legacy help-icon video tutorial popup --}}
    <div
        id="sl-help-video-modal"
        class="sl-help-video-modal"
        hidden
        aria-hidden="true"
    >
        <div class="sl-help-video-backdrop" data-sl-help-close></div>
        <div class="sl-help-video-window" role="dialog" aria-modal="true" aria-label="Video Tutorial">
            <button type="button" class="sl-help-video-close" data-sl-help-close aria-label="Close">&times;</button>
            <div class="sl-help-video-frame" id="sl-help-video-frame"></div>
        </div>
    </div>

    <style>
        .sl-help-video-modal[hidden] { display: none !important; }
        .sl-help-video-modal {
            position: fixed; inset: 0; z-index: 80;
            display: flex; align-items: center; justify-content: center;
        }
        .sl-help-video-backdrop {
            position: absolute; inset: 0; background: rgba(0,0,0,.55);
        }
        .sl-help-video-window {
            position: relative; z-index: 1; background: #fff;
            padding: 28px 16px 16px; border-radius: 6px;
            box-shadow: 0 8px 30px rgba(0,0,0,.35); width: min(520px, 94vw);
        }
        .sl-help-video-close {
            position: absolute; top: 4px; right: 8px; border: 0; background: transparent;
            font-size: 28px; line-height: 1; cursor: pointer; color: #333;
        }
        .sl-help-video-frame iframe {
            display: block; width: 100%; height: 300px; border: 0;
        }
    </style>
    <script>
        (function () {
            var modal = document.getElementById('sl-help-video-modal');
            var frame = document.getElementById('sl-help-video-frame');
            if (! modal || ! frame) return;

            function openVideo(url) {
                frame.innerHTML = '<iframe src="' + url + '" frameborder="0" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>';
                modal.hidden = false;
                modal.setAttribute('aria-hidden', 'false');
            }

            function closeVideo() {
                frame.innerHTML = '';
                modal.hidden = true;
                modal.setAttribute('aria-hidden', 'true');
            }

            document.addEventListener('click', function (e) {
                var link = e.target.closest('a.sl-help-video');
                if (link) {
                    e.preventDefault();
                    e.stopPropagation();
                    openVideo(link.getAttribute('data-video') || link.getAttribute('href'));
                    return;
                }
                if (e.target.closest('[data-sl-help-close]')) {
                    closeVideo();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && ! modal.hidden) {
                    closeVideo();
                }
            });

            // The Form Builder iframe (same origin) posts its help-video requests here
            // so the in-iframe "?" help icons reuse this working modal.
            window.addEventListener('message', function (e) {
                if (e.origin !== window.location.origin) return;
                var d = e.data || {};
                if (d && d.type === 'scanlink-open-help-video' && d.url) {
                    openVideo(d.url);
                }
            });
        })();
    </script>

    {{-- Live phone preview: commit deferred form fields + reload iframe from session draft --}}
    <script>
        (function () {
            var timer = null;

            function previewIframe() {
                return document.querySelector('.iphone-preview-container iframe');
            }

            function reloadPreviewIframe() {
                var iframe = previewIframe();
                if (! iframe || ! iframe.src) {
                    return;
                }
                try {
                    var url = new URL(iframe.src, window.location.origin);
                    url.searchParams.set('_r', String(Date.now()));
                    iframe.src = url.toString();
                } catch (err) {
                    iframe.src = iframe.src;
                }
            }

            document.addEventListener('livewire:init', function () {
                Livewire.on('refresh-phone-preview', function () {
                    // wire:key remount usually handles this; force reload as backup.
                    setTimeout(reloadPreviewIframe, 30);
                });
            });

                function scheduleDraftPush() {
                    // Shares HasLegacyProfileEditorLayout::updated()'s timer handle on purpose.
                    // That hook schedules the same pushPhonePreviewDraft() server-side on every
                    // `data.*` change; with separate timers a single keystroke queued two full
                    // schema re-renders 100ms apart. One handle means the later schedule simply
                    // replaces the earlier one.
                    clearTimeout(window.__slPhonePreviewTimer);
                    clearTimeout(timer);
                    timer = window.__slPhonePreviewTimer = setTimeout(function () {
                        try {
                            (Livewire.all() || []).forEach(function (component) {
                                try {
                                    component.call('pushPhonePreviewDraft');
                                } catch (e) {}
                            });
                        } catch (e) {}
                    }, 450);
                }

                function bindLivePreview() {
                    var root = document.querySelector('.sl-add-form-left');
                    if (! root || root.dataset.slPreviewBound === '1') {
                        return;
                    }
                    root.dataset.slPreviewBound = '1';

                    var handler = function (event) {
                        var target = event.target;
                        if (! target || ! root.contains(target)) {
                            return;
                        }
                        // While a modal action is open, the CKEditor commit-sync dispatches
                        // synthetic input events; pushing preview drafts then cascades into
                        // extra Livewire requests and makes the modal slow to close. Skip it.
                        if (document.querySelector('.fi-modal-open')) {
                            return;
                        }
                        if (target.type === 'file') {
                            return;
                        }
                        // Colour Selector updates the QR client-side; don't push a phone-preview
                        // draft (Livewire morph would wipe the canvas recolour).
                        if (target.closest && target.closest('.sl-code-colour-picker, .fi-fo-color-picker, hex-color-picker')) {
                            return;
                        }
                        if (typeof Livewire === 'undefined') {
                            return;
                        }
                        scheduleDraftPush();
                    };

                    root.addEventListener('input', handler, true);
                    root.addEventListener('change', handler, true);
                }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bindLivePreview);
            } else {
                bindLivePreview();
            }
            document.addEventListener('livewire:navigated', bindLivePreview);
        })();
    </script>

    {{-- "Use an existing form". Rendered once here rather than inside the Form Builder panel,
         which can sit beside the phone or among the sections (a schema component, outside
         this view's Livewire scope) - the modal is a fixed overlay, so where it lives in the
         markup does not matter, but its island needs this view. --}}
    @include('filament.portal.profiles.existing-form-modal')
</x-filament-panels::page>
