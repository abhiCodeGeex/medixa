@extends('medixa.layouts.app')

@section('title', 'Section settings')
@section('subheading', $participant->full_name.' — choose which sections are shown and what each level can do')

@section('header_actions')
    <a href="{{ route('medixa.participants.show', $participant) }}" class="mx-btn mx-btn-soft">Back to profile</a>
@endsection

@push('styles')
<style>
    .mx-perm-table { width: 100%; border-collapse: collapse; min-width: 860px; }
    .mx-perm-table th, .mx-perm-table td { padding: 12px 8px; border-bottom: 1px solid var(--mx-line); vertical-align: middle; text-align: center; }
    .mx-perm-table th:first-child, .mx-perm-table td:first-child { text-align: left; padding-left: 0; }
    .mx-perm-table thead th { font-size: 12px; font-weight: 700; color: var(--mx-muted); text-transform: uppercase; letter-spacing: .04em; background: #F8FBFD; }
    .mx-perm-table thead th small { display: block; text-transform: none; letter-spacing: 0; font-weight: 500; font-size: 12px; margin-top: 2px; }
    .mx-perm-table tbody tr:hover { background: #F8FBFD; }
    .mx-perm-table tbody tr:last-child td { border-bottom: 0; }
    /* Each action is a toggle chip: the real checkbox sits invisibly on top, so it stays keyboard and screen-reader friendly. */
    .mx-perm-cell { display: inline-flex; gap: 4px; flex-wrap: nowrap; }
    .mx-perm-cell label { position: relative; display: grid; place-items: center; width: 30px; height: 30px; margin: 0; border: 1px solid #C9D8E3; border-radius: 8px; background: #fff; color: var(--mx-muted); font-size: 12px; font-weight: 700; cursor: pointer; transition: background .12s, color .12s, border-color .12s; }
    .mx-perm-cell label:hover { border-color: var(--mx-blue); color: var(--mx-blue); }
    .mx-perm-cell input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
    .mx-perm-cell label:has(input:checked) { background: var(--mx-blue); border-color: var(--mx-blue); color: #fff; }
    .mx-perm-cell label:has(input:focus-visible) { outline: 3px solid rgba(11, 82, 204, .45); outline-offset: 2px; }
    .mx-perm-legend { display: flex; gap: 8px 18px; flex-wrap: wrap; font-size: 13px; color: var(--mx-muted); margin: 0 0 16px; padding: 12px 14px; background: #F8FBFD; border: 1px solid var(--mx-line); border-radius: 10px; }
    .mx-perm-legend strong { display: inline-grid; place-items: center; width: 22px; height: 22px; border-radius: 6px; background: var(--mx-blue); color: #fff; font-size: 11px; margin-right: 4px; }
    .mx-perm-custom { display: inline-block; margin-top: 4px; font-size: 11px; font-weight: 700; color: var(--mx-warn); background: #FEF3DC; padding: 1px 8px; border-radius: 999px; }
    .mx-perm-reset { display: inline-flex; align-items: center; gap: 4px; font-size: 13px; font-weight: 500; color: var(--mx-muted); margin: 0; white-space: nowrap; }
    .mx-perm-wrap { overflow-x: auto; margin: 0 -4px; padding: 0 4px; }
    .mx-perm-foot { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--mx-line); }
    .mx-perm-foot p { margin: 0; font-size: 13px; max-width: 620px; }
</style>
@endpush

@section('content')
@php
    $letters = ['view' => 'V', 'create' => 'C', 'edit' => 'E', 'delete' => 'D'];
    $titles = [
        'view' => 'View: see the section',
        'create' => 'Create: fill an empty section, add files, add care notes',
        'edit' => 'Edit: change existing values and care notes',
        'delete' => 'Delete: clear the section, remove files, delete care notes',
    ];
@endphp
<form method="post" action="{{ route('medixa.participants.settings.update', $participant) }}" class="mx-card">
    @csrf
    @method('PUT')

    <p class="mx-perm-legend" aria-label="Legend">
        @foreach ($actions as $action)
            <span><strong>{{ $letters[$action] ?? strtoupper($action[0]) }}</strong> = {{ $titles[$action] ?? ucfirst($action) }}</span>
        @endforeach
    </p>

    <div class="mx-perm-wrap">
    <table class="mx-perm-table">
        <thead>
            <tr>
                <th>Section</th>
                <th>Shown</th>
                @foreach ($levels as $level => $label)
                    <th>Level {{ $level }}<small>{{ $label }}</small></th>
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
                        <input type="checkbox" name="visible[{{ $key }}]" value="1" @checked($row['visible']) aria-label="Show {{ $row['label'] }}">
                    </td>
                    @foreach ($levels as $level => $label)
                        <td>
                            <span class="mx-perm-cell">
                                @foreach ($actions as $action)
                                    <label title="{{ $titles[$action] ?? $action }} (level {{ $level }})">
                                        {{ $letters[$action] ?? strtoupper($action[0]) }}
                                        <input type="checkbox" name="permissions[{{ $key }}][{{ $level }}][]" value="{{ $action }}"
                                               @checked(in_array($action, $row['matrix'][$level] ?? [], true))
                                               aria-label="{{ $row['label'] }}: {{ $action }} for level {{ $level }}">
                                    </label>
                                @endforeach
                            </span>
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
        <p class="mx-muted">Ticking create, edit or delete also gives view. Tick "Defaults" to put a row back to the template defaults.
            Hidden sections are only visible to managers (level {{ config('medixa.manage_level') }}).</p>
        <button type="submit" class="mx-btn mx-btn-primary">Save settings</button>
    </div>
</form>
@endsection
