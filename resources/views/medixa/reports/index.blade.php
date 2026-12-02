@extends('medixa.layouts.app')

@section('title', 'Reports')
@section('subheading', 'Audit log for the participants you manage.')

@section('header_actions')
    @if ($hasManaged)
        <a href="{{ route('medixa.reports.export', request()->only(['participant', 'action', 'from', 'to'])) }}" class="mx-btn mx-btn-primary">Export CSV</a>
    @endif
@endsection

@push('styles')
<style>
    .mx-filter { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; }
    .mx-filter .mx-field { margin-bottom: 0; min-width: 160px; }
    .mx-report-stats { margin-bottom: 18px; }
</style>
@endpush

@section('content')
    @if (! $hasManaged)
        <div class="mx-card"><p class="mx-muted">Reports are available for participants you manage (level {{ config('medixa.manage_level', 4) }}). You don't manage any participants yet.</p></div>
    @else
        <div class="mx-grid-3 mx-report-stats">
            <div class="mx-stat"><strong>{{ $summary['scans'] }}</strong><span>Scans (last 7 days)</span></div>
            <div class="mx-stat"><strong>{{ $summary['emergency'] }}</strong><span>Emergency views (last 7 days)</span></div>
            <div class="mx-stat"><strong>{{ $summary['edits'] }}</strong><span>Edits (last 7 days)</span></div>
        </div>

        <form method="get" action="{{ route('medixa.reports.index') }}" class="mx-card mx-filter">
            <div class="mx-field">
                <label for="participant">Participant</label>
                <select id="participant" name="participant">
                    <option value="">All</option>
                    @foreach ($participants as $p)
                        <option value="{{ $p->id }}" @selected($filters['participant'] === $p->id)>{{ $p->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mx-field">
                <label for="action">Action</label>
                <select id="action" name="action">
                    <option value="">All</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ str_replace('_', ' ', ucfirst($action)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mx-field">
                <label for="from">From</label>
                <input type="date" id="from" name="from" value="{{ $filters['from']?->format('Y-m-d') }}">
            </div>
            <div class="mx-field">
                <label for="to">To</label>
                <input type="date" id="to" name="to" value="{{ $filters['to']?->format('Y-m-d') }}">
            </div>
            <button type="submit" class="mx-btn mx-btn-soft">Filter</button>
            <a href="{{ route('medixa.reports.index') }}" class="mx-btn mx-btn-link">Reset</a>
        </form>

        <div class="mx-card">
            <table class="mx-table">
                <thead>
                    <tr><th>Time</th><th>Participant</th><th>User</th><th>Action</th><th>Method</th><th>Section</th><th>IP</th></tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td title="{{ $log->created_at?->toDateTimeString() }}">{{ $log->created_at?->format('j M Y, g:i a') }}</td>
                            <td>{{ $log->participant?->full_name ?? '—' }}</td>
                            <td>{{ $log->user?->name ?? 'Public scan' }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($log->action)) }}</td>
                            <td>{{ $log->method ?? '—' }}</td>
                            <td>{{ $log->section_key ? (config('medixa.sections.'.$log->section_key.'.label') ?? $log->section_key) : '—' }}</td>
                            <td>{{ $log->ip ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="mx-muted">No activity found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $logs->links('medixa.partials.pagination') }}
        </div>
    @endif
@endsection
