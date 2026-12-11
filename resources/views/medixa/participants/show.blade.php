@extends('medixa.layouts.app')

@section('title', $participant->full_name)
@section('subheading')
    {{ $participant->date_of_birth ? 'DOB '.$participant->date_of_birth->format('j M Y') : 'DOB not set' }}
    • {{ config('medixa.statuses.'.$participant->status, $participant->status) }}
    • {{ config('medixa.id_types.'.$participant->id_type, $participant->id_type) }}
@endsection

@section('header_actions')
    @if ($canManage)
        <a href="{{ route('medixa.participants.edit', $participant) }}" class="mx-btn mx-btn-soft">Edit patient</a>
        <a href="{{ route('medixa.participants.settings', $participant) }}" class="mx-btn mx-btn-soft">Section settings</a>
        <a href="{{ route('medixa.participants.full', $participant) }}" class="mx-btn mx-btn-primary">Full profile view</a>
    @endif
@endsection

@include('medixa.participants._styles')

@section('content')
<div class="mx-card" style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;">
    @include('medixa.participants._avatar', ['participant' => $participant, 'size' => 72])
    <div style="flex:1 1 240px;">
        <div style="font-weight:700;font-size:20px;">{{ $participant->full_name }}</div>
        @if ($canManage)
            <a href="{{ route('medixa.participants.edit', $participant) }}#photo" class="mx-muted" style="font-size:14px;">{{ $participant->photo_path ? 'Change photo' : 'Add photo' }}</a>
        @elseif ($canEditProfile)
            <form method="post" action="{{ route('medixa.participants.photo.update', $participant) }}" enctype="multipart/form-data" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:6px;">
                @csrf
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required aria-label="Choose a photo">
                <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">{{ $participant->photo_path ? 'Replace photo' : 'Upload photo' }}</button>
            </form>
        @endif
    </div>
    <a href="{{ route('medixa.participants.notes.index', $participant) }}" class="mx-btn mx-btn-soft">Care notes</a>
</div>

@if ($canManage)
    @include('medixa.participants._access')
@else
    @include('medixa.participants._access_readonly')
@endif

@if (count($sections) > 1)
    <div class="mx-filter" role="group" aria-label="Show sections" data-section-filter>
        <button type="button" aria-pressed="true" data-filter="all">All</button>
        @foreach ($sections as $key => $s)
            @php $tone = \App\Services\Medixa\SectionPresenter::ALERT_SECTIONS[$key] ?? null; @endphp
            <button type="button" aria-pressed="false" data-filter="{{ $key }}" aria-controls="section-{{ $key }}" @class(['mx-filter-'.$tone => $tone])>
                {{ $s['def']['label'] ?? $key }}@if ($s['is_list']) ({{ count($s['items']) }})@endif
            </button>
        @endforeach
    </div>
@endif

@forelse ($sections as $key => $s)
    @php
        $tone = \App\Services\Medixa\SectionPresenter::ALERT_SECTIONS[$key] ?? null;
    @endphp
    <section @class(['mx-card', 'mx-sec-hidden' => ! $s['visible'], 'mx-sec-'.$tone => $tone && $s['items'] !== []]) id="section-{{ $key }}" data-section="{{ $key }}">
        <div class="mx-sec-head">
            <h2>
                {{ $s['def']['label'] ?? $key }}@if ($s['is_list'])<span class="mx-sec-count"> ({{ count($s['items']) }})</span>@endif
                @if ($canManage && $s['public'])<span class="mx-badge mx-badge-warn" title="Shown on the scan page to anyone">Public</span>@endif
                @if (! $s['visible'])<span class="mx-badge mx-badge-muted" title="Hidden from all users. Only you see it.">Hidden</span>@endif
            </h2>
            <div class="mx-sec-actions">
                @if ($canManage)
                    <form method="post" action="{{ route('medixa.participants.sections.toggle', [$participant, $key]) }}">
                        @csrf
                        <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">{{ $s['visible'] ? 'Hide' : 'Show' }}</button>
                    </form>
                @endif
                @if ($s['can_edit'])
                    <a href="{{ route('medixa.participants.sections.edit', [$participant, $key]) }}" class="mx-btn mx-btn-primary mx-btn-sm">{{ $s['has_data'] ? 'Edit' : 'Add' }}</a>
                    @if ($s['has_data'])
                        <form method="post" action="{{ route('medixa.participants.sections.destroy', [$participant, $key]) }}"
                              onsubmit="return confirm('Clear all {{ e(strtolower($s['def']['label'] ?? 'section')) }} information? Stored files are deleted too. This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="mx-btn mx-btn-danger mx-btn-sm">Clear</button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
        @if (! empty($s['def']['description']))
            <p class="mx-muted mx-sec-desc">{{ $s['def']['description'] }}</p>
        @endif

        @include('medixa.participants._section_body', ['key' => $key, 's' => $s])
        @if ($s['updated_at'])
            <p class="mx-muted" style="font-size:12px; margin:12px 0 0;">Updated {{ $s['updated_at']->diffForHumans() }}</p>
        @endif
    </section>
@empty
    <div class="mx-card"><p>Your role does not include any sections of this patient.</p></div>
@endforelse
@endsection

@push('scripts')
<script>
    // Section filter: "All" shows every section; other buttons toggle a section on/off (several may
    // be chosen). Choosing none goes back to All. No reload.
    (function () {
        var bar = document.querySelector('[data-section-filter]');
        if (!bar) { return; }
        var buttons = Array.prototype.slice.call(bar.querySelectorAll('button[data-filter]'));
        var sections = Array.prototype.slice.call(document.querySelectorAll('[data-section]'));
        function apply() {
            var chosen = buttons.filter(function (b) { return b.dataset.filter !== 'all' && b.getAttribute('aria-pressed') === 'true'; })
                .map(function (b) { return b.dataset.filter; });
            buttons[0].setAttribute('aria-pressed', chosen.length === 0 ? 'true' : 'false');
            sections.forEach(function (el) {
                el.hidden = chosen.length > 0 && chosen.indexOf(el.dataset.section) === -1;
            });
        }
        buttons.forEach(function (b) {
            b.addEventListener('click', function () {
                if (b.dataset.filter === 'all') {
                    buttons.forEach(function (o) { o.setAttribute('aria-pressed', 'false'); });
                } else {
                    b.setAttribute('aria-pressed', b.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
                }
                apply();
            });
        });
    })();
</script>
@endpush
