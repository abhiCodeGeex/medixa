@extends('medixa.layouts.app')

@section('title', 'Section settings')
@section('subheading', $participant->full_name.' — choose which sections are shown and what each level can do')

@section('header_actions')
    <a href="{{ route('medixa.participants.show', $participant) }}" class="mx-btn mx-btn-soft">Back to profile</a>
@endsection

@section('content')
<form method="post" action="{{ route('medixa.participants.settings.update', $participant) }}" class="mx-card">
    @csrf
    @method('PUT')
    <table class="mx-table">
        <thead>
            <tr>
                <th>Section</th>
                <th>Shown</th>
                @foreach ($levels as $level => $label)
                    <th>L{{ $level }} · {{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $key => $row)
                <tr>
                    <td><strong>{{ $row['label'] }}</strong></td>
                    <td>
                        <input type="checkbox" name="visible[{{ $key }}]" value="1" @checked($row['visible']) aria-label="Show {{ $row['label'] }}">
                    </td>
                    @foreach ($levels as $level => $label)
                        <td>
                            <select name="permissions[{{ $key }}][{{ $level }}]" aria-label="{{ $row['label'] }} for level {{ $level }}"
                                    style="border:1px solid var(--mx-line); border-radius:8px; padding:6px 8px; font:inherit;">
                                @foreach (['none' => 'None', 'view' => 'View', 'edit' => 'Edit'] as $value => $text)
                                    <option value="{{ $value }}" @selected($row['matrix'][$level] === $value)>{{ $text }}</option>
                                @endforeach
                            </select>
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="mx-muted" style="font-size:13px;">Hidden sections are only visible to managers (level {{ config('medixa.manage_level') }}).</p>
    <button type="submit" class="mx-btn mx-btn-primary">Save settings</button>
</form>
@endsection
