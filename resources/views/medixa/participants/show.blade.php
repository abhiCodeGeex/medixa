@extends('medixa.layouts.app')

@section('title', $participant->full_name)
@section('subheading')
    {{ $participant->date_of_birth ? 'DOB '.$participant->date_of_birth->format('j M Y') : 'DOB not set' }}
    • {{ config('medixa.statuses.'.$participant->status, $participant->status) }}
    • {{ config('medixa.id_types.'.$participant->id_type, $participant->id_type) }}
    • Your level: {{ $levelLabel }}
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
    .mx-sec-perms { display: inline-block; margin-left: 6px; padding: 2px 8px; border-radius: 999px; background: #EEF3FB; color: var(--mx-muted); font-size: 12px; font-weight: 500; vertical-align: middle; }
    .mx-sec-hidden { opacity: .6; background: #F7F9FB; }
    .mx-dl { display: grid; grid-template-columns: minmax(140px, 240px) 1fr; gap: 0 24px; margin: 0; }
    .mx-dl dt, .mx-dl dd { padding: 10px 0; border-bottom: 1px solid #EEF3F7; }
    .mx-dl dt:nth-last-of-type(1), .mx-dl dd:last-of-type { border-bottom: 0; }
    .mx-dl dt { color: var(--mx-muted); font-size: 14px; }
    .mx-dl dd { margin: 0; font-weight: 500; }
    /* pre-line only on the value itself, so Blade's indentation does not push it down a line */
    .mx-dl .mx-val { white-space: pre-line; }
    .mx-files { margin: 0; padding-left: 18px; }
    @media (max-width: 600px) { .mx-dl { grid-template-columns: 1fr; } .mx-dl dd { margin-bottom: 8px; } }
</style>
@endpush

@section('content')
<div class="mx-card" style="display:flex;gap:16px;align-items:center;">
    @include('medixa.participants._avatar', ['participant' => $participant, 'size' => 72])
    <div>
        <div style="font-weight:700;font-size:20px;">{{ $participant->full_name }}</div>
        @if ($canManage)
            <a href="{{ route('medixa.participants.edit', $participant) }}#photo" class="mx-muted" style="font-size:14px;">{{ $participant->photo_path ? 'Change photo' : 'Add photo' }}</a>
        @endif
    </div>
</div>

@forelse ($sections as $key => $s)
    <section @class(['mx-card', 'mx-sec-hidden' => ! $s['visible']]) id="section-{{ $key }}">
        <div class="mx-sec-head">
            <h2>
                {{ $s['def']['label'] ?? $key }}
                @if (! empty($s['def']['emergency']))<span class="mx-badge mx-badge-warn">Emergency</span>@endif
                @if (! $s['visible'])<span class="mx-badge mx-badge-muted">Hidden</span>@endif
                <span class="mx-sec-perms" title="What you can do in this section">{{ collect($s['actions'])->map(fn ($a) => ucfirst($a))->implode(' · ') }}</span>
            </h2>
            <div class="mx-sec-actions">
                @if ($canManage)
                    <form method="post" action="{{ route('medixa.participants.sections.toggle', [$participant, $key]) }}">
                        @csrf
                        <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">{{ $s['visible'] ? 'Hide' : 'Show' }}</button>
                    </form>
                @endif
                @if (empty($s['def']['records']))
                    {{-- One button: Edit when they may change it, otherwise Add (both open the same form). --}}
                    @if ($s['can_edit'])
                        <a href="{{ route('medixa.participants.sections.edit', [$participant, $key]) }}" class="mx-btn mx-btn-primary mx-btn-sm">Edit</a>
                    @elseif ($s['can_add'])
                        <a href="{{ route('medixa.participants.sections.edit', [$participant, $key]) }}" class="mx-btn mx-btn-primary mx-btn-sm">Add</a>
                    @endif
                    @if ($s['can_clear'])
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
            <dl class="mx-dl">
                @foreach ($s['def']['fields'] ?? [] as $field)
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
            @if ($s['updated_at'])
                <p class="mx-muted" style="font-size:12px; margin:12px 0 0;">Updated {{ $s['updated_at']->diffForHumans() }}</p>
            @endif
        @endif
    </section>
@empty
    <div class="mx-card"><p>Your access level does not include any sections of this profile.</p></div>
@endforelse
@endsection
