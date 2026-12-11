@extends('medixa.layouts.app')

@section('title', 'Section settings')
@section('subheading', $participant->full_name.' — choose which sections are shown, and to whom')

@section('header_actions')
    <a href="{{ route('medixa.participants.show', $participant) }}" class="mx-btn mx-btn-soft">Back to patient</a>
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
    .mx-perm-table input[type=checkbox] { width: 20px; height: 20px; cursor: pointer; accent-color: var(--mx-blue); }
    /* Show = a switch, like the client's screenshot */
    .mx-switch { position: relative; display: inline-block; width: 44px; height: 24px; margin: 0; }
    .mx-switch input { position: absolute; inset: 0; width: 100% !important; height: 100% !important; margin: 0; opacity: 0; cursor: pointer; z-index: 1; }
    .mx-switch span { position: absolute; inset: 0; border-radius: 999px; background: #C9D8E3; transition: background .15s; }
    .mx-switch span::after { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; transition: transform .15s; box-shadow: 0 1px 2px rgba(0,0,0,.2); }
    .mx-switch input:checked + span { background: var(--mx-blue); }
    .mx-switch input:checked + span::after { transform: translateX(20px); }
    .mx-switch input:focus-visible + span { outline: 3px solid rgba(11, 82, 204, .45); outline-offset: 2px; }
    .mx-perm-desc { display: block; font-size: 13px; color: var(--mx-muted); font-weight: 400; }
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
                <th>Show<small>Off = hidden from users</small></th>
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
                        <strong>{{ $row['label'] }}</strong>
                        @if ($row['description'])<span class="mx-perm-desc">{{ $row['description'] }}</span>@endif
                        @if ($row['customised'])<span class="mx-perm-custom">Custom for this patient</span>@endif
                    </td>
                    <td>
                        <label class="mx-switch"><input type="checkbox" name="ticks[{{ $key }}][show]" value="1" @checked($row['ticks']['show']) aria-label="Show {{ $row['label'] }}"><span></span></label>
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
        <p class="mx-muted">You always see every section, including hidden ones (marked "Hidden"). Your Family, Carer and Doctor users see a section when it is shown and ticked for their role;
            users with Edit Profile can change the sections they see. Public sections are on the scan page (QR / wristband) for anyone.
            Tick "Defaults" to put a row back to the template defaults. Care notes are open to everyone with access.</p>
        <button type="submit" class="mx-btn mx-btn-primary">Save settings</button>
    </div>
</form>
@endsection
