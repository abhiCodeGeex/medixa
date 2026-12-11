@extends('medixa.layouts.app')

@section('title', 'Section settings')
@section('subheading', $participant->full_name.' — choose which sections are shown, and to whom')

@section('header_actions')
    <a href="{{ route('medixa.participants.show', $participant) }}" class="mx-btn mx-btn-soft">Back to profile</a>
@endsection

@push('styles')
<style>
    .mx-perm-table { width: 100%; border-collapse: collapse; min-width: 720px; }
    .mx-perm-table th, .mx-perm-table td { padding: 12px 8px; border-bottom: 1px solid var(--mx-line); vertical-align: middle; text-align: center; }
    .mx-perm-table th:first-child, .mx-perm-table td:first-child { text-align: left; padding-left: 0; }
    .mx-perm-table thead th { font-size: 12px; font-weight: 700; color: var(--mx-muted); text-transform: uppercase; letter-spacing: .04em; background: #F8FBFD; }
    .mx-perm-table thead th small { display: block; text-transform: none; letter-spacing: 0; font-weight: 500; font-size: 12px; margin-top: 2px; }
    .mx-perm-table tbody tr:hover { background: #F8FBFD; }
    .mx-perm-table tbody tr:last-child td { border-bottom: 0; }
    .mx-perm-table input[type=checkbox] { width: 20px; height: 20px; cursor: pointer; }
    .mx-perm-custom { display: inline-block; margin-top: 4px; font-size: 11px; font-weight: 700; color: var(--mx-warn); background: #FEF3DC; padding: 1px 8px; border-radius: 999px; }
    .mx-perm-reset { display: inline-flex; align-items: center; gap: 4px; font-size: 13px; font-weight: 500; color: var(--mx-muted); margin: 0; white-space: nowrap; }
    .mx-perm-wrap { overflow-x: auto; margin: 0 -4px; padding: 0 4px; }
    .mx-perm-foot { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--mx-line); }
    .mx-perm-foot p { margin: 0; font-size: 13px; max-width: 620px; }
</style>
@endpush

@section('content')
@php
    $hints = [
        'public' => 'On the scan page, for anyone (no login)',
        'family' => 'People with the Family role',
        'carer' => 'People with the Carer role',
        'doctor' => 'People with the Doctor role',
    ];
@endphp
<form method="post" action="{{ route('medixa.participants.settings.update', $participant) }}" class="mx-card">
    @csrf
    @method('PUT')

    <div class="mx-perm-wrap">
    <table class="mx-perm-table">
        <thead>
            <tr>
                <th>Section</th>
                <th>Show<small>Off = managers only</small></th>
                @foreach ($audiences as $tick => $label)
                    <th>{{ $label }}<small>{{ $tick === 'public' ? 'Scan page' : 'Role' }}</small></th>
                @endforeach
                <th>Reset</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $key => $row)
                <tr>
                    <td>
                        <input type="hidden" name="rows[{{ $key }}]" value="1">
                        <strong>{{ $row['label'] }}</strong><br>
                        @if ($row['customised'])<span class="mx-perm-custom">Custom for this participant</span>@endif
                    </td>
                    <td>
                        <input type="checkbox" name="ticks[{{ $key }}][show]" value="1" @checked($row['ticks']['show']) aria-label="Show {{ $row['label'] }}">
                    </td>
                    @foreach ($audiences as $tick => $label)
                        <td>
                            <input type="checkbox" name="ticks[{{ $key }}][{{ $tick }}]" value="1" @checked($row['ticks'][$tick])
                                   title="{{ $hints[$tick] ?? $label }}" aria-label="{{ $row['label'] }}: {{ $label }}">
                        </td>
                    @endforeach
                    <td>
                        <label class="mx-perm-reset" title="Use the template defaults for this section">
                            <input type="checkbox" name="reset[{{ $key }}]" value="1" aria-label="Reset {{ $row['label'] }} to template defaults"> Defaults
                        </label>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>
    <div class="mx-perm-foot">
        <p class="mx-muted">Managers always see every section, including hidden ones. Family, Carer and Doctor see a section when it is shown and ticked for their role;
            people with Edit Profile can change the sections they see. Public sections are on the scan page for anyone.
            Tick "Defaults" to put a row back to the template defaults. Care notes are open to everyone with access.</p>
        <button type="submit" class="mx-btn mx-btn-primary">Save settings</button>
    </div>
</form>
@endsection
