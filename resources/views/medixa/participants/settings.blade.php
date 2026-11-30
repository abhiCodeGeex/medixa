@extends('medixa.layouts.app')

@section('title', 'Section settings')
@section('subheading', $participant->full_name.' — choose which sections are shown and what each level can do')

@section('header_actions')
    <a href="{{ route('medixa.participants.show', $participant) }}" class="mx-btn mx-btn-soft">Back to profile</a>
@endsection

@push('styles')
<style>
    .mx-perm-table { width: 100%; border-collapse: collapse; }
    .mx-perm-table th, .mx-perm-table td { padding: 8px 6px; border-bottom: 1px solid var(--mx-line); vertical-align: middle; text-align: center; }
    .mx-perm-table th:first-child, .mx-perm-table td:first-child { text-align: left; }
    .mx-perm-table th { font-size: 13px; font-weight: 600; }
    .mx-perm-cell { display: inline-flex; gap: 4px; flex-wrap: nowrap; }
    .mx-perm-cell label { display: inline-flex; flex-direction: column; align-items: center; font-size: 11px; font-weight: 600; color: var(--mx-muted); margin: 0; cursor: pointer; }
    .mx-perm-cell input { margin: 2px 0 0; }
    .mx-perm-legend { display: flex; gap: 14px; flex-wrap: wrap; font-size: 13px; margin: 0 0 12px; }
    .mx-perm-custom { font-size: 11px; color: var(--mx-muted); display: block; font-weight: 400; }
    .mx-perm-wrap { overflow-x: auto; }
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
                    <th>L{{ $level }} · {{ $label }}</th>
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
                        <label title="Use the template defaults for this section" style="font-size:12px; font-weight:400; margin:0;">
                            <input type="checkbox" name="reset[{{ $key }}]" value="1" aria-label="Reset {{ $row['label'] }} to template defaults"> Defaults
                        </label>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>
    <p class="mx-muted" style="font-size:13px;">Ticking create, edit or delete also gives view. Tick "Defaults" to put a row back to the template defaults.
        Hidden sections are only visible to managers (level {{ config('medixa.manage_level') }}).</p>
    <button type="submit" class="mx-btn mx-btn-primary">Save settings</button>
</form>
@endsection
