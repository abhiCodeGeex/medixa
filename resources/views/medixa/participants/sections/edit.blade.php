@extends('medixa.layouts.app')

@section('title', $def['label'] ?? $sectionKey)
@section('subheading', $participant->full_name)

@section('header_actions')
    <a href="{{ route('medixa.participants.show', $participant) }}" class="mx-btn mx-btn-soft">Back to profile</a>
@endsection

@section('content')
<form method="post" action="{{ route('medixa.participants.sections.update', [$participant, $sectionKey]) }}" enctype="multipart/form-data" class="mx-card">
    @csrf
    @method('PUT')

    @foreach ($def['fields'] as $field)
        @php
            $name = $field['name'];
            $type = $field['type'] ?? 'text';
            $value = old($name, $data[$name] ?? null);
            $required = ! empty($field['required']);
        @endphp
        <div class="mx-field">
            @if ($type === 'boolean')
                <label style="display:flex; gap:8px; align-items:center;">
                    <input type="hidden" name="{{ $name }}" value="0">
                    <input type="checkbox" name="{{ $name }}" value="1" @checked((bool) $value)>
                    {{ $field['label'] }}
                </label>
            @else
                <label for="f-{{ $name }}">{{ $field['label'] }}@if ($required) <span aria-hidden="true">*</span>@endif</label>

                @if ($type === 'textarea')
                    <textarea id="f-{{ $name }}" name="{{ $name }}" maxlength="5000" @required($required)>{{ $value }}</textarea>
                @elseif ($type === 'select')
                    <select id="f-{{ $name }}" name="{{ $name }}" @required($required)>
                        <option value="">—</option>
                        @foreach ($field['options'] ?? [] as $option)
                            <option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                @elseif ($type === 'date')
                    <input type="date" id="f-{{ $name }}" name="{{ $name }}" value="{{ $value }}" @required($required)>
                @elseif ($type === 'files')
                    @php $files = array_values((array) ($data[$name] ?? [])); @endphp
                    @if ($files)
                        <ul style="list-style:none; padding:0; margin:0 0 10px;">
                            @foreach ($files as $i => $file)
                                <li style="margin-bottom:6px;">
                                    <a href="{{ route('medixa.participants.sections.download', [$participant, $sectionKey, $name, $i]) }}">{{ $file['name'] }}</a>
                                    @if (in_array('delete', $actions ?? [], true))
                                        <label style="display:inline; font-weight:400; margin-left:10px;">
                                            <input type="checkbox" name="remove_{{ $name }}[]" value="{{ $i }}"> Remove
                                        </label>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <input type="file" id="f-{{ $name }}" name="{{ $name }}[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                    <p class="mx-muted" style="font-size:13px; margin:6px 0 0;">PDF, JPG, PNG, DOC or DOCX, up to 10 MB each.</p>
                @else
                    <input type="{{ ['phone' => 'tel', 'email' => 'email'][$type] ?? 'text' }}" id="f-{{ $name }}" name="{{ $name }}"
                           value="{{ $value }}" maxlength="{{ $type === 'phone' ? 40 : 255 }}" @required($required)>
                @endif
            @endif
        </div>
    @endforeach

    <button type="submit" class="mx-btn mx-btn-primary">Save {{ strtolower($def['label'] ?? 'section') }}</button>
</form>
@endsection
