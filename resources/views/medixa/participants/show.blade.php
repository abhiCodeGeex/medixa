@extends('medixa.layouts.app')

@section('title', $participant->full_name)
@section('subheading')
    {{ $participant->date_of_birth ? 'DOB '.$participant->date_of_birth->format('j M Y') : 'DOB not set' }}
    • {{ config('medixa.statuses.'.$participant->status, $participant->status) }}
    • {{ config('medixa.id_types.'.$participant->id_type, $participant->id_type) }}
    • Your role: {{ $roleLabel }}
@endsection

@section('header_actions')
    @if ($canManage)
        <a href="{{ route('medixa.participants.edit', $participant) }}" class="mx-btn mx-btn-soft">Edit details</a>
        <a href="{{ route('medixa.participants.settings', $participant) }}" class="mx-btn mx-btn-soft">Section settings</a>
        @if (Route::has('medixa.participants.access.index'))
            <a href="{{ route('medixa.participants.access.index', $participant) }}" class="mx-btn mx-btn-primary">Manage access</a>
        @endif
    @endif
@endsection

@push('styles')
<style>
    .mx-sec-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; flex-wrap: wrap; }
    .mx-sec-head h2 { margin: 0; }
    .mx-sec-actions { display: flex; gap: 8px; align-items: center; }
    .mx-sec-count { color: var(--mx-muted); font-weight: 500; }
    .mx-sec-hidden { opacity: .6; background: #F7F9FB; }
    .mx-sec-red { border-left: 4px solid #b42318; }
    .mx-sec-red h2 { color: #b42318; }
    .mx-sec-orange { border-left: 4px solid #c2620a; }
    .mx-sec-orange h2 { color: #b45309; }
    .mx-dl { display: grid; grid-template-columns: minmax(140px, 240px) 1fr; gap: 0 24px; margin: 0; }
    .mx-dl dt, .mx-dl dd { padding: 10px 0; border-bottom: 1px solid #EEF3F7; }
    .mx-dl dt:nth-last-of-type(1), .mx-dl dd:last-of-type { border-bottom: 0; }
    .mx-dl dt { color: var(--mx-muted); font-size: 14px; }
    .mx-dl dd { margin: 0; font-weight: 500; }
    /* pre-line only on the value itself, so Blade's indentation does not push it down a line */
    .mx-dl .mx-val { white-space: pre-line; }
    .mx-files { margin: 0; padding-left: 18px; }
    .mx-items { list-style: none; margin: 0; padding: 0; display: grid; gap: 10px; }
    .mx-item { border: 1px solid #E3EBF2; border-radius: 10px; padding: 10px 14px; }
    .mx-item-title { font-weight: 700; margin-bottom: 4px; }
    .mx-item-row { font-size: 14px; white-space: pre-line; }
    .mx-item-row span { color: var(--mx-muted); }
    @media (max-width: 600px) { .mx-dl { grid-template-columns: 1fr; } .mx-dl dd { margin-bottom: 8px; } }
</style>
@endpush

@section('content')
<div class="mx-card" style="display:flex;gap:16px;align-items:center;">
    @include('medixa.participants._avatar', ['participant' => $participant, 'size' => 72])
    <div>
        <div style="font-weight:700;font-size:20px;">{{ $participant->full_name }}</div>
        @if ($canEditProfile)
            <a href="{{ route('medixa.participants.edit', $participant) }}#photo" class="mx-muted" style="font-size:14px;">{{ $participant->photo_path ? 'Change photo' : 'Add photo' }}</a>
        @endif
    </div>
</div>

@forelse ($sections as $key => $s)
    @php
        $tone = \App\Services\Medixa\SectionPresenter::ALERT_SECTIONS[$key] ?? null;
        $itemFields = $s['def']['items']['fields'] ?? [];
    @endphp
    <section @class(['mx-card', 'mx-sec-hidden' => ! $s['visible'], 'mx-sec-'.$tone => $tone && $s['items'] !== []]) id="section-{{ $key }}">
        <div class="mx-sec-head">
            <h2>
                {{ $s['def']['label'] ?? $key }}@if ($s['is_list'])<span class="mx-sec-count"> ({{ count($s['items']) }})</span>@endif
                @if ($s['public'])<span class="mx-badge mx-badge-warn" title="Shown on the scan page to anyone">Public</span>@endif
                @if (! $s['visible'])<span class="mx-badge mx-badge-muted" title="Only managers see this section">Hidden</span>@endif
            </h2>
            <div class="mx-sec-actions">
                @if ($canManage && empty($s['def']['records']))
                    <form method="post" action="{{ route('medixa.participants.sections.toggle', [$participant, $key]) }}">
                        @csrf
                        <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">{{ $s['visible'] ? 'Hide' : 'Show' }}</button>
                    </form>
                @endif
                @if (empty($s['def']['records']) && $s['can_edit'])
                    <a href="{{ route('medixa.participants.sections.edit', [$participant, $key]) }}" class="mx-btn mx-btn-primary mx-btn-sm">{{ $s['has_data'] ? 'Edit' : 'Add' }}</a>
                    @if ($s['has_data'])
                        <form method="post" action="{{ route('medixa.participants.sections.destroy', [$participant, $key]) }}"
                              onsubmit="return confirm('Clear all {{ e(strtolower($s['def']['label'] ?? 'section')) }} data? Stored files are deleted too. This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="mx-btn mx-btn-danger mx-btn-sm">Clear</button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

        @if (! empty($s['def']['records']))
            @if (Route::has('medixa.participants.notes.index'))
                <a href="{{ route('medixa.participants.notes.index', $participant) }}" class="mx-btn mx-btn-soft mx-btn-sm">Open {{ strtolower($s['def']['label'] ?? 'records') }}</a>
            @else
                <p class="mx-muted">Coming soon.</p>
            @endif
        @else
            @if ($s['is_list'])
                @if ($s['items'] === [])
                    <p class="mx-muted" style="margin:0 0 8px;">None recorded.</p>
                @else
                    <ul class="mx-items">
                        @foreach ($s['items'] as $item)
                            <li class="mx-item">
                                @foreach ($itemFields as $i => $field)
                                    @php $display = \App\Services\Medixa\SectionPresenter::display($field['type'] ?? 'text', $item[$field['name']] ?? null); @endphp
                                    @if ($display !== null)
                                        @if ($i === 0)
                                            <div class="mx-item-title">{{ $display }}</div>
                                        @else
                                            <div class="mx-item-row"><span>{{ $field['label'] }}:</span> {{ $display }}</div>
                                        @endif
                                    @endif
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif

            @if (! empty($s['def']['fields']))
            <dl class="mx-dl" @if ($s['is_list']) style="margin-top:12px;" @endif>
                @foreach ($s['def']['fields'] as $field)
                    @php $value = $s['data'][$field['name']] ?? null; $type = $field['type'] ?? 'text'; @endphp
                    <dt>{{ $field['label'] }}</dt>
                    <dd>
                        @if ($type === 'boolean')
                            {{ $value === null ? '—' : ($value ? 'Yes' : 'No') }}
                        @elseif ($type === 'files')
                            @if (empty($value))
                                —
                            @else
                                <ul class="mx-files">
                                    @foreach (array_values((array) $value) as $i => $file)
                                        <li><a href="{{ route('medixa.participants.sections.download', [$participant, $key, $field['name'], $i]) }}">{{ $file['name'] }}</a>
                                            <span class="mx-muted" style="font-size:12px;">({{ number_format(($file['size'] ?? 0) / 1024, 0) }} KB)</span></li>
                                    @endforeach
                                </ul>
                            @endif
                        @elseif ($type === 'date' && filled($value))
                            {{ \Illuminate\Support\Carbon::parse($value)->format('j M Y') }}
                        @else
                            <span class="mx-val">{{ filled($value) ? $value : '—' }}</span>
                        @endif
                    </dd>
                @endforeach
            </dl>
            @endif
            @if ($s['updated_at'])
                <p class="mx-muted" style="font-size:12px; margin:12px 0 0;">Updated {{ $s['updated_at']->diffForHumans() }}</p>
            @endif
        @endif
    </section>
@empty
    <div class="mx-card"><p>Your role does not include any sections of this profile.</p></div>
@endforelse
@endsection
