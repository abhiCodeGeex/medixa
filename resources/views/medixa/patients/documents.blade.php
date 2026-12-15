{{-- Every document of a patient, newest first, with filters and pages. Data: PatientDocumentController::index(). --}}
@extends('medixa.layouts.app')

@section('title', 'Documents')
@section('subheading', $patient->full_name.' · '.$total.' '.($total === 1 ? 'document' : 'documents').' in total')

@section('header_actions')
    <a href="{{ route('medixa.patients.show', $patient) }}#documents" class="mx-btn mx-btn-soft">Back to patient</a>
@endsection

@push('styles')
<style>
    .mx-doc-filters { display: grid; grid-template-columns: minmax(180px, 2fr) minmax(140px, 1fr) minmax(140px, 1fr) minmax(140px, 1fr) auto; gap: 10px; align-items: end; }
    .mx-doc-filters .mx-field { margin: 0; }
    .mx-doc-filters .mx-field label { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #5B6B7C; }
    .mx-doc-actions { display: flex; gap: 6px; }
    .mx-doc-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .mx-doc-table th { text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #5B6B7C; background: #F1F5F9; padding: 9px 10px; }
    .mx-doc-table td { padding: 9px 10px; border-top: 1px solid #E6EDF3; vertical-align: middle; }
    .mx-doc-table td.r { text-align: right; white-space: nowrap; }
    .mx-doc-table form { display: inline; margin: 0; }
    .mx-doc-name { display: inline-flex; gap: 8px; align-items: center; font-weight: 600; color: #0E1A33; overflow-wrap: anywhere; }
    .mx-doc-name small { display: block; font-weight: 400; color: #6A7A8B; }
    .mx-doc-ic { color: #D3272F; flex: none; }
    .mx-doc-ic.img { color: #1556B8; }
    .mx-doc-btn { width: 30px; height: 30px; display: inline-grid; place-items: center; border: 0; border-radius: 6px; background: transparent; color: #1556B8; cursor: pointer; padding: 0; }
    .mx-doc-btn.del { color: #D3272F; }
    .mx-doc-btn:hover { background: #EEF4FA; }
    .mx-doc-summary { margin: 0 0 12px; color: #5B6B7C; font-size: 14px; }
    @media (max-width: 900px) {
        .mx-doc-filters { grid-template-columns: 1fr 1fr; }
        .mx-doc-filters .mx-field:first-child { grid-column: 1 / -1; }
        .mx-doc-table .hide-sm { display: none; }
    }
</style>
@endpush

@section('content')
    @unless (auth()->user()->isCareOwner())
        @include('medixa.layouts.partials.owner-icons')
    @endunless

    <form method="get" class="mx-card mx-doc-filters" aria-label="Filter documents">
        <div class="mx-field">
            <label for="df-q">Search</label>
            <input type="search" id="df-q" name="q" value="{{ $filters['q'] }}" placeholder="Document or file name">
        </div>
        <div class="mx-field">
            <label for="df-type">Type</label>
            <select id="df-type" name="type">
                <option value="">Any</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="mx-field">
            <label for="df-from">Uploaded from</label>
            <input type="date" id="df-from" name="from" value="{{ $filters['from'] }}">
        </div>
        <div class="mx-field">
            <label for="df-to">Uploaded to</label>
            <input type="date" id="df-to" name="to" value="{{ $filters['to'] }}">
        </div>
        <div class="mx-doc-actions">
            <button type="submit" class="mx-btn mx-btn-primary">Filter</button>
            @if ($filtered)<a href="{{ route('medixa.patients.documents.index', $patient) }}" class="mx-btn mx-btn-soft">Clear</a>@endif
        </div>
    </form>

    <div class="mx-card">
        @if ($documents->total() === 0)
            <p class="mx-muted" style="margin:0;">{{ $filtered ? 'No documents match these filters.' : 'No documents uploaded yet.' }}</p>
        @else
            <p class="mx-doc-summary">
                @if ($filtered){{ $documents->total() }} of {{ $total }} match. @endif
                Newest first.
            </p>
            <div style="overflow-x:auto">
                <table class="mx-doc-table">
                    <thead><tr><th>Document</th><th>Type</th><th>Uploaded</th><th class="hide-sm">Uploaded by</th><th class="hide-sm">Size</th><th class="r">Actions</th></tr></thead>
                    <tbody>
                    @foreach ($documents as $doc)
                        @php $isImage = str_starts_with((string) $doc['mime'], 'image/'); @endphp
                        <tr>
                            <td><span class="mx-doc-name"><svg @class(['mx-doc-ic', 'img' => $isImage]) width="18" height="18" aria-hidden="true"><use href="#{{ $isImage ? 'i-image' : 'i-pdf' }}"/></svg><span>{{ $doc['name'] }}@if ($doc['name'] !== $doc['file_name'])<small>{{ $doc['file_name'] }}</small>@endif</span></span></td>
                            <td>{{ $types[\App\Http\Controllers\Medixa\PatientDocumentController::type($doc)] }}</td>
                            <td>{{ $doc['uploaded_at']?->copy()->setTimezone(config('app.timezone'))->format('j M Y, g:i a') ?? '–' }}</td>
                            <td class="hide-sm">{{ $doc['uploaded_by'] ?? '–' }}</td>
                            <td class="hide-sm">{{ number_format(max(1, $doc['size'] / 1024)) }} KB</td>
                            <td class="r">
                                <a href="{{ $doc['url'] }}" class="mx-doc-btn" aria-label="Download {{ $doc['name'] }}" title="Download"><svg width="16" height="16" aria-hidden="true"><use href="#i-download"/></svg></a>
                                @if ($canUpload)
                                    <form method="post" action="{{ route('medixa.patients.documents.destroy', [$patient, $doc['index']]) }}" onsubmit="return confirm('Delete this document? This cannot be undone.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="mx-doc-btn del" aria-label="Delete {{ $doc['name'] }}" title="Delete"><svg width="16" height="16" aria-hidden="true"><use href="#i-trash"/></svg></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $documents->links('medixa.partials.pagination') }}
        @endif
    </div>
@endsection
