{{-- One form control of a config field. Expects $field, $name, $id, $value; optional $error. --}}
@php
    $type = $field['type'] ?? 'text';
    $required = ! empty($field['required']);
@endphp
@if ($type === 'boolean')
    <label class="mx-entry-check">
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="1" data-entry-field="{{ $field['name'] }}" @checked((bool) $value)>
        {{ $field['label'] }}
    </label>
@else
    <label for="{{ $id }}">{{ $field['label'] }}@if ($required) <span aria-hidden="true">*</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" maxlength="5000" rows="3" data-entry-field="{{ $field['name'] }}" @required($required)>{{ $value }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" data-entry-field="{{ $field['name'] }}" @required($required)>
            <option value="">—</option>
            @foreach ((array) ($field['options'] ?? []) as $option)
                <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $option }}</option>
            @endforeach
        </select>
    @elseif ($type === 'date')
        <input type="date" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" data-entry-field="{{ $field['name'] }}" @required($required)>
    @else
        <input type="{{ ['phone' => 'tel', 'email' => 'email'][$type] ?? 'text' }}" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" maxlength="{{ $type === 'phone' ? 40 : 255 }}" data-entry-field="{{ $field['name'] }}" @required($required)>
    @endif
@endif
@if (! empty($error))<p class="mx-entry-error">{{ $error }}</p>@endif
