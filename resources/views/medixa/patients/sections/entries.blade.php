{{-- Every entry of one section, newest first, with filters and pages. Data: SectionEntryController::index(). --}}
@extends('medixa.layouts.app')

@php
    $itemLabel = $def['items']['label'] ?? 'Entry';
    $selects = array_values(array_filter($fields, fn ($f) => ($f['type'] ?? 'text') === 'select'));
    $returnTo = request()->fullUrl();
    $profileUrl = route('medixa.patients.show', $patient).'#sec-'.$sectionKey;
@endphp

@section('title', $def['label'])
@section('subheading', $patient->full_name.' · '.$total.' '.($total === 1 ? strtolower($itemLabel) : 'entries').' in total')

@section('header_actions')
    <a href="{{ $profileUrl }}" class="mx-btn mx-btn-soft">Back to patient</a>
    @if ($canEdit)
        <a href="{{ route('medixa.patients.sections.edit', [$patient, $sectionKey]) }}" class="mx-btn mx-btn-primary" data-entry-add="{{ $sectionKey }}">+ Add {{ strtolower($itemLabel) }}</a>
    @endif
@endsection

@include('medixa.patients.sections._assets')

@push('styles')
<style>
    .mx-entry-filters { display: grid; grid-template-columns: minmax(180px, 2fr) {{ str_repeat('minmax(130px, 1fr) ', count($selects)) }}minmax(140px, 1fr) minmax(140px, 1fr) auto; gap: 10px; align-items: end; }
    .mx-entry-filters .mx-field { margin: 0; }
    .mx-entry-filters .mx-field label { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #5B6B7C; }
    .mx-entry-filters-actions { display: flex; gap: 6px; }
    .mx-entry-summary { margin: 0 0 12px; color: #5B6B7C; font-size: 14px; }
    @media (max-width: 900px) { .mx-entry-filters { grid-template-columns: 1fr 1fr; } .mx-entry-filters .mx-field:first-child { grid-column: 1 / -1; } }
</style>
@endpush

@section('content')
    @unless (auth()->user()->isCareOwner())
        @include('medixa.layouts.partials.owner-icons')
    @endunless

    <form method="get" class="mx-card mx-entry-filters" aria-label="Filter {{ strtolower($def['label']) }}">
        <div class="mx-field">
            <label for="ef-q">Search</label>
            <input type="search" id="ef-q" name="q" value="{{ $filters['q'] }}" placeholder="Any text in the {{ strtolower($itemLabel) }}">
        </div>
        @foreach ($selects as $field)
            <div class="mx-field">
                <label for="ef-{{ $field['name'] }}">{{ $field['label'] }}</label>
                <select id="ef-{{ $field['name'] }}" name="f[{{ $field['name'] }}]">
                    <option value="">Any</option>
                    @foreach ((array) ($field['options'] ?? []) as $option)
                        <option value="{{ $option }}" @selected(($filters['f'][$field['name']] ?? '') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="mx-field">
            <label for="ef-from">Added from</label>
            <input type="date" id="ef-from" name="from" value="{{ $filters['from'] }}">
        </div>
        <div class="mx-field">
            <label for="ef-to">Added to</label>
            <input type="date" id="ef-to" name="to" value="{{ $filters['to'] }}">
        </div>
        <div class="mx-entry-filters-actions">
            <button type="submit" class="mx-btn mx-btn-primary">Filter</button>
            @if ($filtered)<a href="{{ route('medixa.patients.sections.entries.index', [$patient, $sectionKey]) }}" class="mx-btn mx-btn-soft">Clear</a>@endif
        </div>
    </form>

    <div class="mx-card">
        @if ($entries->total() === 0)
            <p class="mx-muted" style="margin:0;">{{ $filtered ? 'No '.strtolower($def['label']).' match these filters.' : 'Nothing recorded yet.' }}</p>
        @else
            <p class="mx-entry-summary">
                @if ($filtered){{ $entries->total() }} of {{ $total }} match. @endif
                Newest first.
            </p>
            <div class="mx-entries is-list">
                @foreach ($entries as $entry)
                    @include('medixa.patients.sections._entry', ['key' => $sectionKey, 'entry' => $entry, 'fields' => $fields, 'canEdit' => $canEdit, 'returnTo' => $returnTo, 'itemLabel' => $itemLabel])
                @endforeach
            </div>
            {{ $entries->links('medixa.partials.pagination') }}
        @endif
    </div>

    @if ($canEdit)
        @include('medixa.patients.sections._modals', ['key' => $sectionKey, 'def' => ['fields' => []] + $def, 'data' => $data, 'returnTo' => $returnTo])
    @endif
@endsection
