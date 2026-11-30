        @if (($profile->form_is_enable || $profile->form_active) && $questions->isNotEmpty())
            <form method="post" action="{{ route('scan.form', [$clientUrl, $profile->id]) }}" enctype="multipart/form-data" class="frm_builder" style="margin-top:.75rem;">
                @csrf
                @if ($errors->any())
                    {{-- Never fail silently: name the problem, highlight the fields, scroll to the first one. --}}
                    <div class="sl-form-errors" id="sl-form-errors">
                        <strong>{{ $errors->first('form') ?: $errors->first() }}</strong>
                        <div class="sl-form-errors__hint">Your answers below have been kept — signatures, photos and file uploads need to be re-added.</div>
                    </div>
                @endif
                {{-- Legacy does not print form_title as a form section heading. --}}
                @foreach ($questions as $question)
                    @php
                        $tid = (int) $question->question_type_id;
                        $options = $question->options;
                        $qid = $question->question_id;
                        $required = $question->is_mandatory ? 'required' : '';
                        // Red mandatory marker, used inline on every required element's label.
                        $star = $question->is_mandatory ? ' <span class="mandatory_field">*</span>' : '';
                        $hasError = $errors->has('q_'.$qid);
                    @endphp
                    <div id="fb-q-{{ $qid }}" class="{{ $hasError ? 'fb-q-error' : '' }}" style="margin-bottom:.5rem;"
                        data-sl-mandatory="{{ $question->is_mandatory ? 1 : 0 }}" data-sl-type="{{ $tid }}"
                        data-sl-label="{{ \App\Support\FormSubmissionPresenter::label($question) }}">
                        @if ($hasError)
                            <div class="fb-q-error-msg">This field is required.</div>
                        @endif
                        @switch($tid)
                            @case(1)
                                @if ($question->is_mandatory)<span class="mandatory_field" style="display:inline;">*</span>@endif
                                <input type="text" name="answers[{{ $qid }}]" value="{{ old('answers.'.$qid) }}" {{ $required }}>
                                @break

                            @case(2)
                                <div class="display-html">{!! $question->question_text !!}</div>
                                @break

                            {{-- Legacy (views/mobile/index.php): a Line Divider is an <hr> and Blank Space is
                                 two line breaks. Neither has any text, so printing question_text (as Text
                                 does) drew nothing - profile 6567's dividers vanished from the card. --}}
                            @case(13)
                                <hr class="sl-fb-divider">
                                @break

                            @case(14)
                                <br><br>
                                @break

                            @case(10)
                                <h1>{{ strip_tags($question->question_text) }}</h1>
                                @break

                            @case(12)
                                <h3>{{ strip_tags($question->question_text) }}</h3>
                                @break

                            @case(20)
                                <a class="form-link-btn" style="background:#{{ $question->button_colour ?: '008C00' }};" href="{{ $question->button_link_url ?: '#' }}" target="_blank" rel="noopener">
                                    {{ $question->question_text ?: 'Open link' }}
                                </a>
                                @break

                            @case(21)
                                @php $docHref = \App\Support\FormBuilderMedia::resolveDocumentHref($question); @endphp
                                @if ($docHref)
                                    <a class="form-link-btn" style="background:#{{ $question->button_colour ?: '008C00' }};" href="{{ $docHref }}" target="_blank" rel="noopener">
                                        {{ $question->doc_title ?: 'View document' }}
                                    </a>
                                @endif
                                @break

                            @case(23)
                                @php $docChoices = \App\Support\FormBuilderMedia::documentChoices($question); @endphp
                                {{-- question_text stores the internal upload filename(s) (fb_doc_*) — never show those. --}}
                                @if ($question->question_text
                                    && ! str_contains($question->question_text, ',')
                                    && ! str_contains($question->question_text, ':::')
                                    && ! preg_match('/^fb_(doc|img)_/i', $question->question_text))
                                    <p style="font-weight:600;margin-bottom:.35rem;">{{ $question->question_text }}</p>
                                @endif
                                @if ($question->is_mandatory)<span class="mandatory_field" style="display:inline;">*</span>@endif
                                <div class="field-choice">
                                    @foreach ($docChoices as $doc)
                                        <div style="margin-bottom:.35rem;">
                                            <label>
                                                {{-- No `required` per box: that would force EVERY document to be ticked.
                                                     "At least one" is checked before submit (slMissingMandatory). --}}
                                                <input type="checkbox" name="answers[{{ $qid }}][]" value="{{ $doc['title'] }}">
                                                {{ $doc['title'] }}
                                            </label>
                                            @if ($doc['href'])
                                                <a href="{{ $doc['href'] }}" target="_blank" rel="noopener" style="font-size:.85rem;margin-left:.5rem;">Download</a>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                                @break

                            @case(3)
                                @php
                                    $choiceLabel = \App\Support\FormBuilderMedia::choiceLabel($question);
                                    $choiceOptions = \App\Support\FormBuilderMedia::choiceOptions($question);
                                @endphp
                                @if ($question->is_mandatory)<span class="mandatory_field" style="display:inline;">*</span>@endif
                                <div class="field-choice">
                                    @foreach ($choiceOptions as $optionName)
                                        <label>
                                            <input type="radio" name="answers[{{ $qid }}]" value="{{ $optionName }}" @checked(old('answers.'.$qid) === $optionName) {{ $required }}>
                                            <span class="choice-label">{{ $optionName }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @break

                            @case(4)
                                @php
                                    $choiceLabel = \App\Support\FormBuilderMedia::choiceLabel($question);
                                    $choiceOptions = \App\Support\FormBuilderMedia::choiceOptions($question);
                                @endphp
                                @if ($question->is_mandatory)<span class="mandatory_field" style="display:inline;">*</span>@endif
                                <div class="field-choice">
                                    @foreach ($choiceOptions as $optionName)
                                        <label>
                                            <input type="checkbox" name="answers[{{ $qid }}][]" value="{{ $optionName }}" @checked(in_array($optionName, (array) old('answers.'.$qid, []), true))>
                                            <span class="choice-label">{{ $optionName }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @break

                            @case(5)
                                @php
                                    $choiceLabel = \App\Support\FormBuilderMedia::choiceLabel($question);
                                    $choiceOptions = \App\Support\FormBuilderMedia::choiceOptions($question);
                                @endphp
                                @if ($question->is_mandatory)<span class="mandatory_field" style="display:inline;">*</span>@endif
                                <select name="answers[{{ $qid }}]" {{ $required }}>
                                    <option value="">Select…</option>
                                    @foreach ($choiceOptions as $optionName)
                                        <option value="{{ $optionName }}" @selected(old('answers.'.$qid) === $optionName)>{{ $optionName }}</option>
                                    @endforeach
                                </select>
                                @break

                            @case(6)
                                @php
                                    $scaleFrom = (int) ($options->firstWhere('question_option_type_id', 1)?->option_name ?? 1);
                                    $scaleTo = (int) ($options->firstWhere('question_option_type_id', 2)?->option_name ?? 5);
                                    if ($scaleFrom > $scaleTo) { [$scaleFrom, $scaleTo] = [$scaleTo, $scaleFrom]; }
                                @endphp
                                @if ($question->is_mandatory)<span class="mandatory_field" style="display:inline;">*</span>@endif
                                <select name="answers[{{ $qid }}]" {{ $required }}>
                                    <option value="">Select…</option>
                                    @for ($i = $scaleFrom; $i <= $scaleTo; $i++)
                                        <option value="{{ $i }}" @selected(old('answers.'.$qid) == $i)>{{ $i }}</option>
                                    @endfor
                                </select>
                                @break

                            @case(7)
                                @php
                                    $rows = $options->where('question_option_type_id', 5);
                                    $cols = $options->where('question_option_type_id', 6);
                                @endphp
                                @if ($question->is_mandatory)<span class="mandatory_field" style="display:inline;">*</span>@endif
                                @php $oldGrid = (array) old('answers.'.$qid, []); @endphp
                                @if ($rows->isNotEmpty() && $cols->isNotEmpty())
                                    <table class="field-grid">
                                        <thead>
                                            <tr>
                                                <th></th>
                                                @foreach ($cols as $col)
                                                    <th>{{ $col->option_name }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($rows as $row)
                                                <tr>
                                                    <th style="text-align:left;">{{ $row->option_name }}</th>
                                                    @foreach ($cols as $col)
                                                        <td>
                                                            <input type="radio" name="answers[{{ $qid }}][{{ $row->option_name }}]" value="{{ $col->option_name }}" @checked(($oldGrid[$row->option_name] ?? null) === $col->option_name)>
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <textarea name="answers[{{ $qid }}]" rows="2" {{ $required }}>{{ is_string(old('answers.'.$qid)) ? old('answers.'.$qid) : '' }}</textarea>
                                @endif
                                @break

                            @case(8)
                                @if ($question->is_mandatory)<span class="mandatory_field" style="display:inline;">*</span>@endif
                                <input type="date" name="answers[{{ $qid }}]" value="{{ old('answers.'.$qid) }}" {{ $required }}>
                                @break

                            @case(9)
                                @if ($question->is_mandatory)<span class="mandatory_field" style="display:inline;">*</span>@endif
                                <input type="time" name="answers[{{ $qid }}]" value="{{ old('answers.'.$qid) }}" {{ $required }}>
                                @break

                            @case(11)
                                @php
                                    $imgUrl = \App\Support\FormBuilderMedia::url($question->image_url)
                                        ?: \App\Support\FormBuilderMedia::url($question->question_text);
                                    $align = \App\Support\FormBuilderMedia::alignCss($question->image_align);
                                @endphp
                                @if ($question->image_title)
                                    <p style="font-weight:600;text-align:{{ $align }};">{{ $question->image_title }}</p>
                                @endif
                                @if ($imgUrl)
                                    <div style="text-align:{{ $align }};">
                                        <img src="{{ $imgUrl }}" alt="{{ $question->image_title ?: 'Form image' }}" style="max-width:100%;border-radius:8px;">
                                    </div>
                                @elseif ($question->question_text)
                                    <div class="display-html">{!! $question->question_text !!}</div>
                                @endif
                                @break

                            @case(15)
                                @if ($question->is_mandatory)<span class="mandatory_field" style="display:inline;">*</span>@endif
                                <textarea name="answers[{{ $qid }}]" rows="3" {{ $required }}>{{ old('answers.'.$qid) }}</textarea>
                                @break

                            @case(16)
                                {{-- Legacy parity: fields first, signature pad last; repeatable via Add another. --}}
                                <div class="sl-repeat" data-sl-repeat>
                                    <div class="sl-repeat-item">
                                        @if ($question->include_name)
                                            <label>Name{!! $star !!}</label>
                                            <input type="text" name="answers_meta[{{ $qid }}][name][]" value="{{ old('answers_meta.'.$qid.'.name.0') }}" {{ $required }}>
                                        @endif
                                        @if ($question->include_employer)
                                            <label>Employer{!! $star !!}</label>
                                            <input type="text" name="answers_meta[{{ $qid }}][employer][]" value="{{ old('answers_meta.'.$qid.'.employer.0') }}" {{ $required }}>
                                        @endif
                                        @if ($question->include_email)
                                            <label>Email{!! $star !!}</label>
                                            <input type="email" name="answers_meta[{{ $qid }}][email][]" value="{{ old('answers_meta.'.$qid.'.email.0') }}" {{ $required }}>
                                        @endif
                                        @if ($question->include_phone)
                                            <label>Phone{!! $star !!}</label>
                                            <input type="text" name="answers_meta[{{ $qid }}][phone][]" value="{{ old('answers_meta.'.$qid.'.phone.0') }}" {{ $required }}>
                                        @endif
                                        <label>{{ $question->question_text }}{!! $star !!}</label>
                                        <div class="signature-wrap">
                                            <canvas class="sl-sig-canvas" width="320" height="120"></canvas>
                                            <input type="hidden" name="answers_meta[{{ $qid }}][signature][]" class="sl-sig-input">
                                            <p style="margin:.35rem 0;"><button type="button" class="btn-outline btn sl-sig-clear">Clear signature</button></p>
                                        </div>
                                    </div>
                                    {{-- Legacy add_another: appends another name + signature entry. --}}
                                    <a href="javascript:;" class="sl-add-another" style="display:inline-block;margin-top:.5rem;font-size:.9rem;color:#0B52CC;font-weight:600;">+ Add another</a>
                                </div>
                                @break

                            @case(17)
                                @if (filled($question->question_text))<label>{{ $question->question_text }}{!! $star !!}</label>@else{!! $question->is_mandatory ? '<span class="mandatory_field" style="display:inline;">*</span>' : '' !!}@endif
                                {{-- Legacy "Add another": native multi-file selection. --}}
                                <input type="file" name="answers_file[{{ $qid }}][]" multiple class="sl-multi-upload" {{ $required }}>
                                @break

                            @case(18)
                                <label>{{ $question->question_text ?: 'Name' }}{!! $star !!}</label>
                                @if ($question->participant_include_signature)
                                    {{-- With a signature pad this stays single-instance (one canvas). --}}
                                    <input type="text" name="answers[{{ $qid }}]" value="{{ is_string(old('answers.'.$qid)) ? old('answers.'.$qid) : '' }}" placeholder="Full name" {{ $required }}>
                                    @if ($question->participant_include_employer)
                                        <label>Employer / company{!! $star !!}</label>
                                        <input type="text" name="answers_meta[{{ $qid }}][employer]" value="{{ old('answers_meta.'.$qid.'.employer') }}" {{ $required }}>
                                    @endif
                                    <label>Signature{!! $star !!}</label>
                                    <div class="signature-wrap">
                                        <canvas id="sig-{{ $qid }}" width="320" height="120"></canvas>
                                        <input type="hidden" name="answers_meta[{{ $qid }}][signature]" id="sig-input-{{ $qid }}">
                                        <p style="margin:.35rem 0;"><button type="button" class="btn-outline btn" onclick="clearSig({{ $qid }})">Clear signature</button></p>
                                    </div>
                                @else
                                    {{-- Legacy "Add another": collect multiple participants in one submission. --}}
                                    <div class="sl-repeat" data-sl-repeat>
                                        <div class="sl-repeat-item">
                                            <input type="text" name="answers[{{ $qid }}][]" value="{{ old('answers.'.$qid.'.0') }}" placeholder="Full name" {{ $required }}>
                                            @if ($question->participant_include_employer)
                                                <input type="text" name="answers_meta[{{ $qid }}][employer][]" value="{{ old('answers_meta.'.$qid.'.employer.0') }}" placeholder="Employer / company{{ $question->is_mandatory ? ' *' : '' }}" style="margin-top:.35rem;" {{ $required }}>
                                            @endif
                                        </div>
                                        <a href="javascript:;" class="sl-add-another" style="display:inline-block;margin-top:.4rem;font-size:.9rem;color:#0B52CC;font-weight:600;">+ Add another</a>
                                    </div>
                                @endif
                                @break

                            @case(19)
                                @if (filled($question->question_text))<label>{{ $question->question_text }}{!! $star !!}</label>@else{!! $question->is_mandatory ? '<span class="mandatory_field" style="display:inline;">*</span>' : '' !!}@endif
                                <div class="sl-loc-row">
                                    <input type="text" name="answers[{{ $qid }}]" id="sl-loc-{{ $qid }}" class="sl-loc-input" value="{{ old('answers.'.$qid) }}" placeholder="Location" {{ $required }}>
                                    <button type="button" class="sl-loc-btn" data-loc-target="sl-loc-{{ $qid }}">
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4.5 8-11a8 8 0 1 0-16 0c0 6.5 8 11 8 11z"/><circle cx="12" cy="11" r="3"/></svg>
                                        Locate me
                                    </button>
                                    <a href="https://maps.google.com" class="sl-loc-map" data-loc-src="sl-loc-{{ $qid }}" target="_blank" rel="noopener">View map</a>
                                </div>
                                @break

                            @case(22)
                                @if (filled($question->question_text))<label>{{ $question->question_text }}{!! $star !!}</label>@endif
                                <div class="sl-repeat" data-sl-repeat>
                                    <div class="sl-repeat-item">
                                        <label>Task | Activity{!! $star !!}</label>
                                        <textarea name="answers_meta[{{ $qid }}][task][]" rows="1" {{ $required }}>{{ old('answers_meta.'.$qid.'.task.0') }}</textarea>
                                        <label>Potential Hazards{!! $star !!}</label>
                                        <textarea name="answers_meta[{{ $qid }}][potential_hazards][]" rows="1" {{ $required }}>{{ old('answers_meta.'.$qid.'.potential_hazards.0') }}</textarea>
                                        <label>Risk Score (Before){!! $star !!}</label>
                                        <select name="answers_meta[{{ $qid }}][risk_score_before][]" style="width:150px;max-width:100%;" {{ $required }}>
                                            <option value="">Select</option>
                                            @for ($rs = 1; $rs <= 5; $rs++)
                                                <option value="{{ $rs }}" @selected(old('answers_meta.'.$qid.'.risk_score_before.0') == $rs)>{{ $rs }}</option>
                                            @endfor
                                        </select>
                                        <label>Photo (optional)</label>
                                        {{-- Legacy SWMS photo input is `multiple`; names are re-indexed per row by the Add-another JS. --}}
                                        <input type="file" name="answers_file[{{ $qid }}][0][]" multiple accept="image/*" class="sl-multi-upload">
                                        <label>Control Measures{!! $star !!}</label>
                                        <textarea name="answers_meta[{{ $qid }}][control_measures][]" rows="1" {{ $required }}>{{ old('answers_meta.'.$qid.'.control_measures.0') }}</textarea>
                                        <label>Risk Score (After){!! $star !!}</label>
                                        <select name="answers_meta[{{ $qid }}][risk_score_after][]" style="width:150px;max-width:100%;" {{ $required }}>
                                            <option value="">Select</option>
                                            @for ($rs = 1; $rs <= 5; $rs++)
                                                <option value="{{ $rs }}" @selected(old('answers_meta.'.$qid.'.risk_score_after.0') == $rs)>{{ $rs }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                    {{-- Legacy add_another_hazard: appends another full SWMS hazard row. --}}
                                    <a href="javascript:;" class="sl-add-another" style="display:inline-block;margin-top:.5rem;font-size:.9rem;color:#0B52CC;font-weight:600;">+ Add another</a>
                                </div>
                                @break

                            @case(24)
                                <label>{{ $question->question_text ?: 'Send email notifications to' }}{!! $star !!}</label>
                                {{-- Legacy "Add another": multiple additional recipient emails. --}}
                                <div class="sl-repeat" data-sl-repeat>
                                    <div class="sl-repeat-item">
                                        <input type="email" name="answers[{{ $qid }}][]" value="{{ old('answers.'.$qid.'.0') }}" {{ $required }}>
                                    </div>
                                    <a href="javascript:;" class="sl-add-another" style="display:inline-block;margin-top:.4rem;font-size:.9rem;color:#0B52CC;font-weight:600;">+ Add another</a>
                                </div>
                                @break

                            @case(25)
                                @php
                                    $bg = $question->covid_bg_color ?: 'ffffff';
                                    $fg = $question->covid_text_color ?: '000000';
                                    if (! str_starts_with($bg, '#')) {
                                        $bg = '#'.$bg;
                                    }
                                    if (! str_starts_with($fg, '#')) {
                                        $fg = '#'.$fg;
                                    }
                                    $locationTypes = config('scanlink.covid_location_descriptions', []);
                                @endphp
                                <div class="covid-checkinform" style="padding:10px;background-color:{{ $bg }};color:{{ $fg }};border-radius:8px;">
                                    @if (filled($question->question_text))
                                        <div class="display-html" style="color:{{ $fg }};margin-bottom:10px;">{!! $question->question_text !!}</div>
                                    @endif

                                    <p>
                                        <span style="color:{{ $fg }};">Visitor name <span style="color:red">*</span></span><br>
                                        <input class="input-field" type="text" name="answers_meta[{{ $qid }}][visitor_name]" value="{{ old('answers_meta.'.$qid.'.visitor_name') }}" required {{ $required }}>
                                    </p>
                                    <p>
                                        <span style="color:{{ $fg }};">Visitor phone <span style="color:red">*</span></span><br>
                                        <input class="input-field" type="text" inputmode="numeric" name="answers_meta[{{ $qid }}][visitor_phone]" value="{{ old('answers_meta.'.$qid.'.visitor_phone') }}" required>
                                    </p>
                                    <p>
                                        <span style="color:{{ $fg }};">Date <span style="color:red">*</span></span><br>
                                        <input class="input-field" type="date" name="answers_meta[{{ $qid }}][checkin_date]" value="{{ old('answers_meta.'.$qid.'.checkin_date') }}" required>
                                    </p>
                                    <p>
                                        <span style="color:{{ $fg }};">Time <span style="color:red">*</span></span><br>
                                        <input class="input-field" type="time" name="answers_meta[{{ $qid }}][checkin_time]" value="{{ old('answers_meta.'.$qid.'.checkin_time') }}" required>
                                    </p>
                                    <p>
                                        <span style="color:{{ $fg }};">Venue name <span style="color:red">*</span></span><br>
                                        <input class="input-field" type="text" name="answers_meta[{{ $qid }}][venue_name]" value="{{ old('answers_meta.'.$qid.'.venue_name') }}" required>
                                    </p>
                                    <p>
                                        <span style="color:{{ $fg }};">Venue Address <span style="color:red">*</span></span><br>
                                        <input class="input-field" type="text" name="answers_meta[{{ $qid }}][venue_address]" value="{{ old('answers_meta.'.$qid.'.venue_address') }}" required>
                                    </p>
                                    <p>
                                        <span style="color:{{ $fg }};">Location Description/Type <span style="color:red">*</span></span><br>
                                        <select
                                            name="answers_meta[{{ $qid }}][location_type]"
                                            class="input-field location_desc_option"
                                            required
                                            onchange="window.slCovidLocationChange && window.slCovidLocationChange(this.value, {{ $qid }}, '{{ $fg }}')"
                                        >
                                            <option value="">Select</option>
                                            @foreach ($locationTypes as $locationType)
                                                <option value="{{ $locationType }}" @selected(old('answers_meta.'.$qid.'.location_type') === $locationType)>{{ $locationType }}</option>
                                            @endforeach
                                        </select>
                                    </p>
                                    <p class="vehicle_no" id="vehicle_no_{{ $qid }}"></p>
                                </div>
                                @break

                            @default
                                <label>{{ $question->question_text }}{!! $star !!}</label>
                                <textarea name="answers[{{ $qid }}]" rows="2" {{ $required }}></textarea>
                        @endswitch
                    </div>
                @endforeach
                @php
                    // Legacy (views/mobile/index.php) printed Submit only when the form had at least
                    // one field to fill in ($input_count > 0). Text, headings, images, dividers,
                    // spacers and web-link / document buttons are display-only, so a form made of
                    // just those (e.g. a page of buttons) has nothing to submit - showing the button
                    // there sent customers empty submissions.
                    $slDisplayOnlyTypes = [2, 10, 11, 12, 13, 14, 20, 21];
                    $slHasInputs = $questions->contains(
                        fn ($q): bool => ! in_array((int) $q->question_type_id, $slDisplayOnlyTypes, true)
                    );
                @endphp
                @if ($slHasInputs)
                    <p style="margin-top:.5rem;"><input class="submit-btn" type="submit" value="Submit"></p>
                @endif
                @if ($errors->any())
                    <script>
                        // Bring the visitor straight to the problem after the redirect back.
                        document.addEventListener('DOMContentLoaded', function () {
                            var target = document.querySelector('.fb-q-error') || document.getElementById('sl-form-errors');
                            if (target) {
                                setTimeout(function () {
                                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                }, 150);
                            }
                        });
                    </script>
                @endif
            </form>
            <div id="sl-form-progressbar" aria-live="polite" aria-busy="false" hidden>
                <img align="absmiddle" src="{{ asset('images/spinner_gray.gif') }}" alt=""> Please Wait&hellip;
            </div>
            <script>
                (function () {
                    var form = document.querySelector('form.frm_builder');
                    if (!form) return;
                    var bar = document.getElementById('sl-form-progressbar');
                    var btn = form.querySelector('.submit-btn');
                    var submitting = false;
                    var submitLabel = btn ? btn.value : 'Submit';

                    function resetSubmitUi() {
                        submitting = false;
                        if (btn) {
                            btn.disabled = false;
                            btn.value = submitLabel;
                        }
                        if (bar) {
                            bar.hidden = true;
                            bar.setAttribute('aria-busy', 'false');
                        }
                        document.body.classList.remove('sl-form-submitting');
                    }

                    function lockSubmitUi() {
                        submitting = true;
                        if (btn) {
                            btn.disabled = true;
                            btn.value = 'Submitting…';
                        }
                        if (bar) {
                            bar.hidden = false;
                            bar.setAttribute('aria-busy', 'true');
                        }
                        document.body.classList.add('sl-form-submitting');
                    }

                    // Mandatory answers the browser cannot enforce on its own: a checkbox group or
                    // document menu (at least one ticked), every row of a grid, and drawn signatures
                    // (they live in hidden inputs). Without this the form went to the server, came
                    // back with "required" errors, and the reload lost the visitor's photos and
                    // signature. The server still checks all of these too.
                    window.slMissingMandatory = function (scope) {
                        var missing = [];
                        scope.querySelectorAll('[data-sl-mandatory="1"]').forEach(function (q) {
                            var type = parseInt(q.getAttribute('data-sl-type'), 10);
                            var bad = false;
                            if (type === 4 || type === 23) {
                                var boxes = q.querySelectorAll('input[type="checkbox"]');
                                bad = boxes.length > 0 && !q.querySelector('input[type="checkbox"]:checked');
                            } else if (type === 7) {
                                q.querySelectorAll('table.field-grid tbody tr').forEach(function (row) {
                                    if (row.querySelector('input[type="radio"]') && !row.querySelector('input[type="radio"]:checked')) {
                                        bad = true;
                                    }
                                });
                            } else if (type === 16) {
                                q.querySelectorAll('.sl-sig-input').forEach(function (sig) {
                                    if (!sig.value) {
                                        bad = true;
                                    }
                                });
                            } else if (type === 18) {
                                var sig18 = q.querySelector('input[type="hidden"][id^="sig-input-"]');
                                bad = !!sig18 && !sig18.value;
                            }
                            if (bad) {
                                missing.push(q);
                            }
                        });
                        return missing;
                    };

                    function slFlagMissing(missing) {
                        form.querySelectorAll('[data-sl-mandatory].fb-q-error').forEach(function (q) {
                            q.classList.remove('fb-q-error');
                            var old = q.querySelector(':scope > .fb-q-error-msg');
                            if (old) {
                                old.remove();
                            }
                        });
                        missing.forEach(function (q) {
                            q.classList.add('fb-q-error');
                            if (!q.querySelector(':scope > .fb-q-error-msg')) {
                                var msg = document.createElement('div');
                                msg.className = 'fb-q-error-msg';
                                msg.textContent = 'This field is required.';
                                q.insertBefore(msg, q.firstChild);
                            }
                        });
                        if (missing.length) {
                            missing[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                            var names = missing.map(function (q) { return q.getAttribute('data-sl-label') || 'a mandatory field'; });
                            (window.slAlert || alert)('Please complete the highlighted mandatory field'
                                + (names.length === 1 ? '' : 's') + ': ' + names.slice(0, 5).join(', ')
                                + (names.length > 5 ? ' and ' + (names.length - 5) + ' more' : '') + '.');
                        }
                    }

                    form.addEventListener('submit', function (e) {
                        if (submitting) {
                            e.preventDefault();
                            e.stopImmediatePropagation();
                            return;
                        }

                        var slMissing = window.slMissingMandatory(form);
                        slFlagMissing(slMissing);
                        if (slMissing.length) {
                            e.preventDefault();
                            e.stopImmediatePropagation();
                            return;
                        }

                        try {
                            if (window.slReindexRepeatFileInputs) {
                                window.slReindexRepeatFileInputs(form);
                            }
                            if (window.slPrepareRepeatFileInputsForSubmit) {
                                window.slPrepareRepeatFileInputsForSubmit(form);
                            }

                            // Whenever the visitor attached anything, POST through
                            // FormData.append. That is the only upload path that behaves the
                            // same in every mobile browser — a native submit can only send
                            // what lives in input.files, which is exactly what phones fail to
                            // let us populate.
                            var hasFiles = false;
                            form.querySelectorAll('input[type="file"]').forEach(function (input) {
                                if (input.classList.contains('sl-cam-input')) {
                                    return;
                                }
                                if (!input.name) {
                                    return;
                                }
                                var stored = window.slGetStoredFiles ? window.slGetStoredFiles(input) : [];
                                if (stored.length) {
                                    hasFiles = true;
                                }
                            });

                            if (hasFiles) {
                                // A native submit can only send input.files, which is exactly
                                // what phones fail to let us populate. Rather than post a form
                                // that quietly drops the photos, stop and say so.
                                if (!window.slSubmitFormWithFiles || !window.fetch || !window.FormData) {
                                    e.preventDefault();
                                    e.stopImmediatePropagation();
                                    resetSubmitUi();
                                    (window.slAlert || alert)('This browser cannot upload attachments. Please try a different browser so your photos are not lost.');
                                    return;
                                }

                                // Bigger than the server will accept in one request: say so
                                // here rather than letting PHP discard the whole body.
                                var totalBytes = 0;
                                form.querySelectorAll('input[type="file"]').forEach(function (input) {
                                    if (input.classList.contains('sl-cam-input') || !input.name) {
                                        return;
                                    }
                                    (window.slGetStoredFiles ? window.slGetStoredFiles(input) : []).forEach(function (f) {
                                        totalBytes += (f && f.size) || 0;
                                    });
                                });
                                // post_max_size is 200M; stay under it so PHP never drops the whole body.
                                if (totalBytes > 190 * 1024 * 1024) {
                                    e.preventDefault();
                                    e.stopImmediatePropagation();
                                    resetSubmitUi();
                                    (window.slAlert || alert)('Your attachments add up to '
                                        + Math.round(totalBytes / 1048576) + 'MB, which is too large to send. '
                                        + 'Please remove some photos and try again.');
                                    return;
                                }

                                e.preventDefault();
                                e.stopImmediatePropagation();
                                window.slSubmitFormWithFiles(form, {
                                    lockSubmitUi: lockSubmitUi,
                                    resetSubmitUi: resetSubmitUi,
                                });
                                return;
                            }

                            lockSubmitUi();
                        } catch (err) {
                            e.preventDefault();
                            e.stopImmediatePropagation();
                            resetSubmitUi();
                            (window.slAlert || alert)('Could not prepare your submission. Please try again.');
                        }
                    }, true);

                    if (btn) {
                        btn.addEventListener('click', function (e) {
                            if (submitting) {
                                e.preventDefault();
                                e.stopImmediatePropagation();
                            }
                        }, true);
                    }

                    // Browser back/forward cache: re-enable if the visitor returns mid-submit.
                    window.addEventListener('pageshow', function (e) {
                        if (e.persisted) {
                            resetSubmitUi();
                        }
                    });
                })();
            </script>
            <script>
                window.slCovidLocationChange = function (value, questionId, labelColor) {
                    const host = document.getElementById('vehicle_no_' + questionId);
                    if (!host) return;
                    if (value === 'Vehicle') {
                        host.innerHTML = '<br><span style="color:' + labelColor + '">Vehicle Registration ID <span style="color:red">*</span></span><br>'
                            + '<input class="input-field" type="text" name="answers_meta[' + questionId + '][vehicle_or_other]" required />';
                    } else if (value === 'Other') {
                        host.innerHTML = '<br><span style="color:' + labelColor + '">Please specify other <span style="color:red">*</span></span><br>'
                            + '<input class="input-field" type="text" name="answers_meta[' + questionId + '][vehicle_or_other]" required />';
                    } else {
                        host.innerHTML = '';
                    }
                };
            </script>
            <script>
                (function () {
                    const pads = {};
                    @foreach ($questions as $question)
                        @if (
                            (int) $question->question_type_id === 16
                            || ((int) $question->question_type_id === 18 && $question->participant_include_signature)
                        )
                            (function initSig{{ $question->question_id }}() {
                                const canvas = document.getElementById('sig-{{ $question->question_id }}');
                                const input = document.getElementById('sig-input-{{ $question->question_id }}');
                                if (!canvas || !input) return;
                                const ctx = canvas.getContext('2d');
                                ctx.strokeStyle = '#111';
                                ctx.lineWidth = 2;
                                ctx.lineCap = 'round';
                                let drawing = false;
                                const pos = (e) => {
                                    const r = canvas.getBoundingClientRect();
                                    const t = e.touches ? e.touches[0] : e;
                                    return { x: t.clientX - r.left, y: t.clientY - r.top };
                                };
                                const start = (e) => { drawing = true; ctx.beginPath(); const p = pos(e); ctx.moveTo(p.x, p.y); e.preventDefault(); };
                                const draw = (e) => { if (!drawing) return; const p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); e.preventDefault(); };
                                const end = () => { drawing = false; input.value = canvas.toDataURL('image/png'); };
                                canvas.addEventListener('mousedown', start);
                                canvas.addEventListener('mousemove', draw);
                                canvas.addEventListener('mouseup', end);
                                canvas.addEventListener('mouseleave', end);
                                canvas.addEventListener('touchstart', start, { passive: false });
                                canvas.addEventListener('touchmove', draw, { passive: false });
                                canvas.addEventListener('touchend', end);
                                pads[{{ $question->question_id }}] = { canvas, input, ctx };
                            })();
                        @endif
                    @endforeach
                    window.clearSig = function (qid) {
                        const pad = pads[qid];
                        if (!pad) return;
                        pad.ctx.clearRect(0, 0, pad.canvas.width, pad.canvas.height);
                        pad.input.value = '';
                    };
                })();
            </script>
            <script>
                // Repeatable signature pads (type 16): class-based init so "Add another" clones work.
                (function () {
                    function initSigCanvas(canvas) {
                        if (!canvas || canvas.dataset.slSigInit === '1') return;
                        canvas.dataset.slSigInit = '1';
                        var wrap = canvas.closest('.signature-wrap');
                        var input = wrap ? wrap.querySelector('.sl-sig-input') : null;
                        var ctx = canvas.getContext('2d');
                        ctx.strokeStyle = '#111';
                        ctx.lineWidth = 2;
                        ctx.lineCap = 'round';
                        var drawing = false;
                        function pos(e) {
                            var r = canvas.getBoundingClientRect();
                            var t = e.touches ? e.touches[0] : e;
                            return { x: t.clientX - r.left, y: t.clientY - r.top };
                        }
                        function start(e) { drawing = true; ctx.beginPath(); var p = pos(e); ctx.moveTo(p.x, p.y); e.preventDefault(); }
                        function draw(e) { if (!drawing) return; var p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); e.preventDefault(); }
                        function end() { drawing = false; if (input) input.value = canvas.toDataURL('image/png'); }
                        canvas.addEventListener('mousedown', start);
                        canvas.addEventListener('mousemove', draw);
                        canvas.addEventListener('mouseup', end);
                        canvas.addEventListener('mouseleave', end);
                        canvas.addEventListener('touchstart', start, { passive: false });
                        canvas.addEventListener('touchmove', draw, { passive: false });
                        canvas.addEventListener('touchend', end);
                    }
                    window.slInitSignatures = function () {
                        document.querySelectorAll('.sl-sig-canvas').forEach(initSigCanvas);
                    };
                    window.slInitSignatures();
                    document.addEventListener('click', function (e) {
                        var btn = e.target.closest('.sl-sig-clear');
                        if (!btn) return;
                        e.preventDefault();
                        var wrap = btn.closest('.signature-wrap');
                        if (!wrap) return;
                        var canvas = wrap.querySelector('.sl-sig-canvas');
                        var input = wrap.querySelector('.sl-sig-input');
                        if (canvas) { canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height); }
                        if (input) input.value = '';
                    });
                })();
            </script>
            <script>
                // Reliable file uploads (SWMS photos, multi-upload): mobile camera + DataTransfer
                // can show a preview while input.files is empty at submit — keep a JS copy and
                // POST via FormData.append so every row/browser submits photos correctly.
                (function () {
                    var store = new WeakMap();
                    // Set while we dispatch our own synthetic `change`, so the sync listener
                    // below does not overwrite the store with an input.files we just failed
                    // to write.
                    var suppressSync = false;

                    function toArray(list) {
                        return Array.prototype.slice.call(list || []);
                    }

                    // `files` is AUTHORITATIVE when passed (camera capture, drag & drop, a
                    // removal). It must be used instead of input.files: writing input.files
                    // is only possible through DataTransfer, and several mobile browsers
                    // accept `new DataTransfer()` but silently ignore items.add(), leaving
                    // input.files empty. Deriving the store from input.files after such a
                    // write loses the visitor's photo with no error anywhere.
                    window.slRememberFiles = function (input, files) {
                        if (!input || input.type !== 'file') {
                            return;
                        }
                        if (input.classList.contains('sl-cam-input') && !input.name) {
                            return;
                        }
                        store.set(input, files ? toArray(files) : toArray(input.files));
                    };

                    window.slGetStoredFiles = function (input) {
                        var saved = store.get(input);
                        if (saved) {
                            return saved;
                        }
                        return toArray(input.files);
                    };

                    // Shrink a camera photo in the BROWSER before it is ever sent. A modern
                    // phone shoots 8-12MP (often 4-8MB) which blows straight past PHP's
                    // upload_max_filesize; the visitor is on site and cannot go and change
                    // php.ini. Resizing here means any photo, from any phone, submits — and
                    // 2560px is still far more detail than a SWMS hazard record needs.
                    var SL_MAX_IMAGE_DIM = 2560;
                    var SL_JPEG_QUALITY = 0.85;
                    // Below this a photo is already small enough to leave untouched.
                    var SL_KEEP_AS_IS_BYTES = 1024 * 1024;

                    window.slDownscaleImage = function (file) {
                        // Anything not a raster photo (documents, GIF/SVG) passes through.
                        if (! file || ! /^image\/(jpeg|jpg|png|webp|heic|heif)$/i.test(file.type || '')) {
                            return Promise.resolve(file);
                        }
                        if (typeof createImageBitmap !== 'function' || ! document.createElement('canvas').getContext) {
                            return Promise.resolve(file);
                        }

                        return createImageBitmap(file).then(function (bmp) {
                            var scale = Math.min(1, SL_MAX_IMAGE_DIM / Math.max(bmp.width, bmp.height));

                            if (scale >= 1 && file.size <= SL_KEEP_AS_IS_BYTES) {
                                if (bmp.close) bmp.close();

                                return file;
                            }

                            var canvas = document.createElement('canvas');
                            canvas.width = Math.max(1, Math.round(bmp.width * scale));
                            canvas.height = Math.max(1, Math.round(bmp.height * scale));
                            canvas.getContext('2d').drawImage(bmp, 0, 0, canvas.width, canvas.height);
                            if (bmp.close) bmp.close();

                            return new Promise(function (resolve) {
                                canvas.toBlob(function (blob) {
                                    // Never hand back something BIGGER than we were given.
                                    if (! blob || blob.size >= file.size) {
                                        resolve(file);

                                        return;
                                    }
                                    var base = String(file.name || 'photo').replace(/\.[^.]+$/, '');
                                    resolve(new File([blob], base + '.jpg', {
                                        type: 'image/jpeg',
                                        lastModified: file.lastModified || Date.now(),
                                    }));
                                }, 'image/jpeg', SL_JPEG_QUALITY);
                            });
                        }).catch(function () {
                            // Undecodable (an exotic HEIC, a revoked temp file) — submit the
                            // original rather than losing the visitor's photo.
                            return file;
                        });
                    };

                    window.slDownscaleAll = function (files) {
                        return Promise.all(toArray(files).map(window.slDownscaleImage));
                    };

                    // Attach files to a field: the JS store is updated first and is what
                    // actually gets submitted; input.files is a best-effort mirror so the
                    // browser's own `required` check and native submit keep working.
                    window.slAddFiles = function (input, files) {
                        var incoming = toArray(files);
                        if (!input || !incoming.length) {
                            return;
                        }
                        window.slDownscaleAll(incoming).then(function (processed) {
                            var current = input.multiple ? window.slGetStoredFiles(input) : [];
                            store.set(input, current.concat(processed));
                            window.slApplyStoredFiles(input);
                            suppressSync = true;
                            try {
                                input.dispatchEvent(new Event('change', { bubbles: true }));
                            } finally {
                                suppressSync = false;
                            }
                        });
                    };

                    window.slApplyStoredFiles = function (input) {
                        var files = window.slGetStoredFiles(input);
                        if (!files.length) {
                            return;
                        }
                        try {
                            var dt = new DataTransfer();
                            files.forEach(function (f) { dt.items.add(f); });
                            // Only write back a list that actually round-tripped — assigning
                            // a short/empty FileList here would destroy the real selection.
                            if (dt.files && dt.files.length === files.length) {
                                input.files = dt.files;
                            }
                        } catch (err) {}
                    };

                    window.slBuildFormDataWithFiles = function (form) {
                        var supportsDelete = typeof FormData.prototype.has === 'function'
                            && typeof FormData.prototype.delete === 'function';
                        var fd = new FormData(form);
                        var appended = 0;
                        var expected = 0;

                        form.querySelectorAll('input[type="file"]').forEach(function (input) {
                            if (input.classList.contains('sl-cam-input') && !input.name) {
                                return;
                            }
                            if (!input.name) {
                                return;
                            }
                            expected += window.slGetStoredFiles(input).length;
                            var files = window.slGetStoredFiles(input);
                            if (supportsDelete) {
                                while (fd.has(input.name)) {
                                    fd.delete(input.name);
                                }
                            }
                            if (!files.length) {
                                return;
                            }
                            files.forEach(function (file) {
                                if (!file || typeof file.size !== 'number' || file.size === 0) {
                                    // An unreadable pick (revoked temp file, empty capture).
                                    // Throwing is deliberate: the caller alerts the visitor
                                    // instead of posting a submission with the photo missing.
                                    throw new Error('unreadable file');
                                }
                                fd.append(input.name, file, file.name || 'upload.jpg');
                                appended++;
                            });
                        });

                        if (expected > 0 && appended !== expected) {
                            throw new Error('attachments incomplete');
                        }

                        return fd;
                    };

                    window.slSubmitFormWithFiles = function (form, ui) {
                        ui.lockSubmitUi();
                        var body;
                        try {
                            body = window.slBuildFormDataWithFiles(form);
                        } catch (err) {
                            ui.resetSubmitUi();
                            (window.slAlert || alert)('Could not attach uploaded files. Please re-select your photos and try again.');
                            return;
                        }

                        var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
                        var timeoutId = controller ? setTimeout(function () {
                            controller.abort();
                        }, 120000) : null;

                        // The scan page this POST redirects back to. Derived from the form
                        // action so it is exact even inside the portal preview.
                        var returnUrl = form.action.replace(/\/form(\?.*)?$/, '');

                        fetch(form.action, {
                            method: 'POST',
                            body: body,
                            credentials: 'same-origin',
                            // MUST be 'manual', never 'follow'. The controller answers with a
                            // 302 carrying Laravel's ONE-REQUEST flash data (form_submitted,
                            // or validation errors). With 'follow', fetch's own GET consumes
                            // and clears that flash, the HTML is thrown away, and the page the
                            // visitor is then sent to shows neither the success popup nor the
                            // errors -- the submission saves but looks like nothing happened.
                            redirect: 'manual',
                            signal: controller ? controller.signal : undefined,
                        }).then(function (response) {
                            if (timeoutId) {
                                clearTimeout(timeoutId);
                            }
                            // A 302 under redirect:'manual' arrives as an opaque response
                            // (type 'opaqueredirect', status 0). That is the success path:
                            // navigate for real so the flash is rendered by the browser.
                            if (response.type === 'opaqueredirect'
                                || response.status === 0
                                || (response.status >= 300 && response.status < 400)) {
                                window.location.replace(returnUrl);
                                return;
                            }
                            if (response.status === 419) {
                                ui.resetSubmitUi();
                                (window.slAlert || alert)('Your session expired. Please refresh the page and try again.');
                                return;
                            }
                            if (response.status === 413) {
                                ui.resetSubmitUi();
                                (window.slAlert || alert)('Upload too large. Please use smaller photos and try again.');
                                return;
                            }
                            if (response.status >= 400) {
                                ui.resetSubmitUi();
                                (window.slAlert || alert)('Submit failed (' + response.status + '). Please try again.');
                                return;
                            }
                            if (response.status >= 200 && response.status < 300) {
                                window.location.replace(returnUrl);
                                return;
                            }
                            ui.resetSubmitUi();
                            (window.slAlert || alert)('Submit failed (unexpected response). Please try again.');
                        }).catch(function (err) {
                            if (timeoutId) {
                                clearTimeout(timeoutId);
                            }
                            ui.resetSubmitUi();
                            var msg = err && err.name === 'AbortError'
                                ? 'Submit timed out. Please check your connection and try again.'
                                : 'Submit failed. Please check your connection and try again.';
                            (window.slAlert || alert)(msg);
                        });
                    };

                    // A real pick through the native file dialog replaces the selection.
                    // A change carrying no files never clears the store — on mobile that is
                    // usually our own failed input.files write, not the visitor.
                    document.addEventListener('change', function (e) {
                        if (suppressSync) {
                            return;
                        }
                        var target = e.target;
                        if (!target || !target.matches || !target.matches('form input[type="file"]:not(.sl-cam-input)')) {
                            return;
                        }
                        var live = toArray(target.files);

                        // A real pick goes through the same downscale as a camera capture,
                        // so browsing to a 6MB photo submits just as reliably.
                        if (live.length) {
                            window.slDownscaleAll(live).then(function (processed) {
                                window.slRememberFiles(target, processed);
                                window.slApplyStoredFiles(target);
                                suppressSync = true;
                                try {
                                    target.dispatchEvent(new Event('change', { bubbles: true }));
                                } finally {
                                    suppressSync = false;
                                }
                            });

                            return;
                        }

                        if (! window.slGetStoredFiles(target).length) {
                            window.slRememberFiles(target, live);
                        }
                    });
                })();
            </script>
            <script>
                // SWMS (and any repeat row with answers_file[qid][row][]): keep row indices
                // aligned with answers_meta[...][] arrays — on add/remove AND on submit.
                (function () {
                    window.slReindexRepeatFileInputs = function (root) {
                        root = root || document;
                        // querySelectorAll never matches the root itself, so a call passing the
                        // wrapper (add / remove another) would otherwise reindex nothing.
                        var wraps = Array.prototype.slice.call(root.querySelectorAll('[data-sl-repeat]'));
                        if (root.matches && root.matches('[data-sl-repeat]')) {
                            wraps.unshift(root);
                        }
                        wraps.forEach(function (wrap) {
                            wrap.querySelectorAll('.sl-repeat-item').forEach(function (row, idx) {
                                row.querySelectorAll('input[type="file"]:not(.sl-cam-input)').forEach(function (fi) {
                                    // Rebuild the WHOLE trailing "[idx][]" — the row index and the
                                    // "[]" that makes it a list. Carrying a captured "][]" over and
                                    // adding our own "]" produced "answers_file[7][0]][]", a name
                                    // PHP's multipart parser rejects outright: the photo is dropped
                                    // before Laravel sees it, with no upload error to report.
                                    var match = fi.name.match(/^(answers_file\[\d+\])\[\d+\]\[\]$/);
                                    if (match) {
                                        fi.name = match[1] + '[' + idx + '][]';
                                        fi.dataset.slFileName = fi.name;
                                    }
                                });
                            });
                        });
                    };

                    window.slPrepareRepeatFileInputsForSubmit = function (root) {
                        (root || document).querySelectorAll('input.sl-cam-input').forEach(function (fi) {
                            fi.removeAttribute('name');
                            fi.disabled = true;
                        });
                        (root || document).querySelectorAll('form input[type="file"]:not(.sl-cam-input)').forEach(function (fi) {
                            fi.disabled = false;
                            if (window.slApplyStoredFiles) {
                                window.slApplyStoredFiles(fi);
                            }
                        });
                    };
                })();
            </script>
            <script>
                // Legacy "Add another": clone the last repeat item, clearing its inputs.
                // Every ADDED section gets a "Remove" link (the original section never does),
                // so only sections created on this page can be deleted.
                (function () {
                    document.addEventListener('click', function (e) {
                        var rm = e.target.closest('.sl-remove-section');
                        if (rm) {
                            e.preventDefault();
                            var wrap = rm.closest('[data-sl-repeat]');
                            var item = rm.closest('.sl-repeat-item');
                            if (item) {
                                item.remove();
                                if (wrap && window.slReindexRepeatFileInputs) {
                                    window.slReindexRepeatFileInputs(wrap);
                                }
                            }
                            return;
                        }
                        var link = e.target.closest('.sl-add-another');
                        if (!link) return;
                        e.preventDefault();
                        var wrap = link.closest('[data-sl-repeat]');
                        if (!wrap) return;
                        var items = wrap.querySelectorAll('.sl-repeat-item');
                        if (!items.length) return;
                        var clone = items[items.length - 1].cloneNode(true);
                        clone.querySelectorAll('input, textarea, select').forEach(function (el) {
                            if (el.type === 'checkbox' || el.type === 'radio') { el.checked = false; } else { el.value = ''; }
                        });
                        // Reset any cloned signature pad so it initialises fresh (blank + re-bound).
                        clone.querySelectorAll('.sl-sig-canvas').forEach(function (c) {
                            c.removeAttribute('data-sl-sig-init');
                            try { c.getContext('2d').clearRect(0, 0, c.width, c.height); } catch (err) {}
                        });
                        // Cloned dropzones/previews/camera UI lose their listeners — strip them and
                        // let slInitDropzones + slInitMobileCamera build fresh ones for the new row.
                        clone.querySelectorAll('.sl-dropzone, .sl-file-preview, .sl-take-photo-btn, .sl-cam-input').forEach(function (el) { el.remove(); });
                        clone.querySelectorAll('input[type="file"]').forEach(function (fi) {
                            fi.removeAttribute('data-sl-dz');
                            fi.removeAttribute('data-sl-cam');
                            fi.classList.remove('sl-file-input-hidden');
                        });
                        if (!clone.querySelector('.sl-remove-section')) {
                            // The bar takes the full row only to right-align; the link inside is
                            // inline, so just the word "Remove" is clickable. A block-level link
                            // here made the whole row delete the section on a stray tap.
                            var bar = document.createElement('div');
                            bar.className = 'sl-remove-section-bar';
                            bar.style.cssText = 'text-align:right;margin-top:.35rem;';
                            var del = document.createElement('a');
                            del.href = 'javascript:;';
                            del.className = 'sl-remove-section';
                            del.textContent = 'Remove';
                            del.style.cssText = 'display:inline-block;color:#c62828;font-size:.85rem;font-weight:700;text-decoration:none;';
                            bar.appendChild(del);
                            clone.appendChild(bar);
                        }
                        wrap.insertBefore(clone, link);
                        if (window.slReindexRepeatFileInputs) {
                            window.slReindexRepeatFileInputs(wrap);
                        }
                        if (window.slInitDropzones) { window.slInitDropzones(); }
                        if (window.slInitMobileCamera) { window.slInitMobileCamera(); }
                        if (window.slInitSignatures) { window.slInitSignatures(); }
                    });
                })();
            </script>
            <script>
                // Multi-image inputs (Upload Button + SWMS photos — the two spots legacy allows
                // multiple files) render as a drag & drop box; dropped/browsed files merge into
                // the input and feed the existing preview strip.
                (function () {
                    function mergeFiles(input, newFiles) {
                        var accepted = Array.prototype.filter.call(newFiles || [], function (f) {
                            return !input.accept || input.accept.indexOf('image') === -1 || /^image\//.test(f.type);
                        });
                        if (!accepted.length || !window.slAddFiles) { return; }
                        window.slAddFiles(input, accepted);
                    }
                    function initDropzone(input) {
                        if (input.dataset.slDz === '1') return;
                        input.dataset.slDz = '1';
                        input.classList.add('sl-file-input-hidden');
                        var box = document.createElement('div');
                        box.className = 'sl-dropzone';
                        box.innerHTML = '<span style="font-size:1.3rem;display:block;margin-bottom:2px;">&#128247;</span>'
                            + 'Drag &amp; drop images here or <span style="color:#0B52CC;font-weight:700;text-decoration:underline;">browse</span>';
                        box.style.cssText = 'border:2px dashed #b6c8b6;border-radius:10px;background:#f6faf6;color:#557055;'
                            + 'text-align:center;padding:16px 10px;font-size:.85rem;cursor:pointer;margin:4px 0 2px;';
                        input.insertAdjacentElement('beforebegin', box);
                        box.addEventListener('click', function () { input.click(); });
                        box.addEventListener('dragover', function (e) { e.preventDefault(); box.style.background = '#e8f6e8'; });
                        box.addEventListener('dragleave', function () { box.style.background = '#f6faf6'; });
                        box.addEventListener('drop', function (e) {
                            e.preventDefault();
                            box.style.background = '#f6faf6';
                            if (e.dataTransfer && e.dataTransfer.files) { mergeFiles(input, e.dataTransfer.files); }
                        });
                    }
                    window.slInitDropzones = function () {
                        document.querySelectorAll('input.sl-multi-upload').forEach(initDropzone);
                    };
                    window.slInitDropzones();
                })();
            </script>
            <script>
                // Every file input shows a live preview of what was chosen — image thumbnails
                // or a document chip — each with a ✕ to remove that file before submitting.
                (function () {
                    function uploadHost(input) {
                        return input.closest('.sl-repeat-item') || input.parentElement;
                    }
                    function findPreviewWrap(input) {
                        var host = uploadHost(input);
                        return host ? host.querySelector('.sl-file-preview') : null;
                    }
                    function previewAnchor(input) {
                        var host = uploadHost(input);
                        return (host && host.querySelector('.sl-cam-input'))
                            || (host && host.querySelector('.sl-take-photo-btn'))
                            || input;
                    }
                    function findUploadInput(wrap) {
                        var el = wrap.previousElementSibling;
                        while (el) {
                            if (el.type === 'file' && !el.classList.contains('sl-cam-input')) { return el; }
                            el = el.previousElementSibling;
                        }
                        return null;
                    }
                    function renderFilePreview(input) {
                        if (input.classList.contains('sl-cam-input')) return;
                        var wrap = findPreviewWrap(input);
                        if (!wrap) {
                            wrap = document.createElement('div');
                            wrap.className = 'sl-file-preview';
                            wrap.style.cssText = 'display:flex;flex-wrap:wrap;gap:8px;margin:6px 0 2px;';
                            previewAnchor(input).insertAdjacentElement('afterend', wrap);
                        }
                        wrap.innerHTML = '';
                        // Render what will be SUBMITTED (the JS store), not input.files —
                        // on mobile the two can differ.
                        var previewFiles = window.slGetStoredFiles
                            ? window.slGetStoredFiles(input)
                            : Array.prototype.slice.call(input.files || []);
                        previewFiles.forEach(function (f, idx) {
                            var item = document.createElement('div');
                            item.style.cssText = 'position:relative;border:1px solid #d1d5db;border-radius:8px;background:#fff;padding:4px;max-width:130px;';
                            if (/^image\//.test(f.type)) {
                                var img = document.createElement('img');
                                img.src = URL.createObjectURL(f);
                                img.onload = function () { URL.revokeObjectURL(img.src); };
                                img.style.cssText = 'display:block;width:120px;height:90px;object-fit:cover;border-radius:5px;';
                                item.appendChild(img);
                            } else {
                                var doc = document.createElement('div');
                                doc.textContent = '📄 ' + f.name;
                                doc.style.cssText = 'font-size:.78rem;color:#374151;max-width:120px;padding:14px 4px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;';
                                item.appendChild(doc);
                            }
                            var rm = document.createElement('button');
                            rm.type = 'button';
                            rm.className = 'sl-file-remove';
                            rm.setAttribute('data-idx', idx);
                            rm.textContent = '×';
                            rm.title = 'Remove';
                            rm.style.cssText = 'position:absolute;top:-7px;right:-7px;width:20px;height:20px;line-height:17px;text-align:center;border:0;border-radius:50%;background:#c62828;color:#fff;font-size:14px;cursor:pointer;padding:0;';
                            item.appendChild(rm);
                            wrap.appendChild(item);
                        });
                    }

                    document.addEventListener('change', function (e) {
                        if (e.target && e.target.matches && e.target.matches('form input[type="file"]:not(.sl-cam-input)')) {
                            renderFilePreview(e.target);
                        }
                    });

                    document.addEventListener('click', function (e) {
                        var rm = e.target.closest && e.target.closest('.sl-file-remove');
                        if (!rm) return;
                        e.preventDefault();
                        var wrap = rm.closest('.sl-file-preview');
                        var input = wrap && findUploadInput(wrap);
                        if (!input) return;
                        var idx = parseInt(rm.getAttribute('data-idx'), 10);
                        var current = window.slGetStoredFiles
                            ? window.slGetStoredFiles(input)
                            : Array.prototype.slice.call(input.files || []);
                        var kept = current.filter(function (f, i) { return i !== idx; });
                        // The store is the source of truth for what gets submitted.
                        if (window.slRememberFiles) { window.slRememberFiles(input, kept); }
                        input.value = '';
                        if (kept.length && window.slApplyStoredFiles) {
                            window.slApplyStoredFiles(input);
                        }
                        renderFilePreview(input);
                    });
                })();
            </script>
            <script>
                // Location Function (type 19): "Locate me" fills GPS coords; "View map" opens Google Maps.
                (function () {
                    document.addEventListener('click', function (e) {
                        var btn = e.target.closest('.sl-loc-btn');
                        if (btn) {
                            var input = document.getElementById(btn.getAttribute('data-loc-target'));
                            if (!input) { return; }
                            // Browsers only allow geolocation on secure (https) origins.
                            if (!navigator.geolocation || (!window.isSecureContext && location.hostname !== 'localhost')) {
                                (window.slAlert || alert)('Location requires a secure (https) connection. Please type your location instead.');
                                return;
                            }
                            var restore = btn.innerHTML;
                            btn.disabled = true;
                            btn.textContent = 'Locating…';
                            navigator.geolocation.getCurrentPosition(function (p) {
                                input.value = p.coords.latitude.toFixed(6) + ', ' + p.coords.longitude.toFixed(6);
                                btn.disabled = false;
                                btn.innerHTML = restore;
                            }, function (err) {
                                btn.disabled = false;
                                btn.innerHTML = restore;
                                // Tell the visitor why nothing happened instead of failing silently.
                                (window.slAlert || alert)(err && err.code === 1
                                    ? 'Location permission was denied. Please allow location access, or type your location.'
                                    : 'Unable to get your location. Please type it instead.');
                            }, { enableHighAccuracy: true, timeout: 8000 });
                            return;
                        }
                        var map = e.target.closest('.sl-loc-map');
                        if (map) {
                            var src = document.getElementById(map.getAttribute('data-loc-src'));
                            var val = src ? src.value.trim() : '';
                            map.href = val
                                ? ('https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(val))
                                : 'https://www.google.com/maps';
                        }
                    });
                })();
            </script>
            <script>
                // Mobile/tablet only: add a "Take photo" (camera capture) option next to every
                // file field so users can shoot a photo, not just pick one from the library.
                // Desktop is left untouched (no camera → an upload-only file picker is correct).
                (function () {
                    function isMobileOrTablet() {
                        var ua = navigator.userAgent || '';
                        // Client Hints: the browser's own mobile flag (most reliable when present).
                        if (navigator.userAgentData && navigator.userAgentData.mobile === true) return true;
                        if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobile|Tablet|Silk|Kindle/i.test(ua)) return true;
                        // iPadOS 13+ masquerades as desktop Safari but reports multi-touch.
                        if (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1) return true;
                        // Real touch device with a coarse primary pointer and no hover — i.e. a phone
                        // or tablet. Guards against touchscreen laptops (which still expose hover / a
                        // fine pointer) and desktop Electron shells (which report maxTouchPoints 0).
                        return navigator.maxTouchPoints > 0
                            && !!window.matchMedia
                            && window.matchMedia('(pointer: coarse)').matches
                            && window.matchMedia('(hover: none)').matches;
                    }

                    function enhanceFileInput(input) {
                        if (input.dataset.slCam === '1' || input.classList.contains('sl-cam-input')) return;
                        input.dataset.slCam = '1';
                        input.dataset.slFileName = input.name;

                        // Hidden input whose `capture` hint opens the rear camera directly.
                        var cam = document.createElement('input');
                        cam.type = 'file';
                        cam.accept = 'image/*';
                        cam.setAttribute('capture', 'environment');
                        cam.className = 'sl-cam-input sl-file-input-hidden';

                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'btn btn-outline sl-take-photo-btn';
                        btn.style.marginTop = '.4rem';
                        btn.innerHTML = '📷 Take photo';

                        input.insertAdjacentElement('afterend', btn);
                        btn.insertAdjacentElement('afterend', cam);

                        btn.addEventListener('click', function () { cam.click(); });
                        cam.addEventListener('change', function () {
                            // Take our own reference to the captured photo BEFORE anything
                            // else: File objects stay valid after cam.value is cleared, and
                            // this reference is what actually gets submitted. Handing the
                            // photo to the real field via DataTransfer is best-effort only.
                            var captured = Array.prototype.slice.call(cam.files || []);
                            if (!captured.length) return;
                            if (window.slAddFiles) {
                                window.slAddFiles(input, captured);
                            }
                            cam.value = '';
                        });
                    }

                    window.slInitMobileCamera = function () {
                        if (!isMobileOrTablet()) return;
                        document.querySelectorAll('form input[type="file"]:not(.sl-cam-input)').forEach(enhanceFileInput);
                    };

                    window.slInitMobileCamera();
                })();
            </script>
        @endif
