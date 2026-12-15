@extends('medixa.layouts.app')

@section('title', $def['label'] ?? $sectionKey)
@section('subheading', $patient->full_name)

@section('header_actions')
    <a href="{{ route('medixa.patients.show', $patient) }}" class="mx-btn mx-btn-soft">Back to patient</a>
@endsection

@push('styles')
<style>
    .mx-rows { display: grid; gap: 12px; margin: 0 0 12px; }
    .mx-row-item { border: 1px solid #E3EBF2; border-radius: 10px; padding: 12px 14px; background: #FBFDFE; }
    .mx-row-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
    .mx-row-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0 14px; }
    .mx-row-grid .mx-field-wide { grid-column: 1 / -1; }
</style>
@endpush

@php
    /** Renders one input. $name = form name, $id = element id, $value = current value. */
    $input = function (array $field, string $name, string $id, $value) {
        $type = $field['type'] ?? 'text';
        $required = ! empty($field['required']);
        $html = '';
        if ($type === 'textarea') {
            $html = '<textarea id="'.e($id).'" name="'.e($name).'" maxlength="5000" rows="3"'.($required ? ' required' : '').'>'.e($value).'</textarea>';
        } elseif ($type === 'select') {
            $html = '<select id="'.e($id).'" name="'.e($name).'"'.($required ? ' required' : '').'><option value="">—</option>';
            foreach ($field['options'] ?? [] as $option) {
                $html .= '<option value="'.e($option).'"'.($value === $option ? ' selected' : '').'>'.e($option).'</option>';
            }
            $html .= '</select>';
        } elseif ($type === 'date') {
            $html = '<input type="date" id="'.e($id).'" name="'.e($name).'" value="'.e($value).'"'.($required ? ' required' : '').'>';
        } else {
            $html = '<input type="'.(['phone' => 'tel', 'email' => 'email'][$type] ?? 'text').'" id="'.e($id).'" name="'.e($name).'" value="'.e($value).'" maxlength="'.($type === 'phone' ? 40 : 255).'"'.($required ? ' required' : '').'>';
        }

        return new \Illuminate\Support\HtmlString($html);
    };
@endphp

@section('content')
<form method="post" action="{{ route('medixa.patients.sections.update', [$patient, $sectionKey]) }}" enctype="multipart/form-data" class="mx-card">
    @csrf
    @method('PUT')

    @if ($itemDef)
        @php
            $rows = old('items', $items);
            $rows = is_array($rows) ? array_values($rows) : [];
            if ($rows === []) { $rows = [[]]; } // always one empty row to fill in
        @endphp
        <h2 style="margin-top:0;font-size:17px;">{{ $def['label'] }}</h2>
        <div class="mx-rows" data-mx-rows>
            @foreach ($rows as $i => $row)
                <div class="mx-row-item" data-mx-row>
                    <div class="mx-row-head">
                        <strong>{{ $itemDef['label'] ?? 'Item' }}</strong>
                        <button type="button" class="mx-btn mx-btn-soft mx-btn-sm" data-mx-remove>Remove</button>
                    </div>
                    @if (! empty($row['_id']))<input type="hidden" name="items[{{ $i }}][_id]" value="{{ $row['_id'] }}">@endif
                    <div class="mx-row-grid">
                        @foreach ($itemDef['fields'] as $field)
                            <div @class(['mx-field', 'mx-field-wide' => ($field['type'] ?? 'text') === 'textarea'])>
                                <label for="item-{{ $i }}-{{ $field['name'] }}">{{ $field['label'] }}@if (! empty($field['required'])) <span aria-hidden="true">*</span>@endif</label>
                                {{ $input(['required' => false] + $field, "items[{$i}][{$field['name']}]", "item-{$i}-{$field['name']}", $row[$field['name']] ?? null) }}
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <template data-mx-template>
            <div class="mx-row-item" data-mx-row>
                <div class="mx-row-head">
                    <strong>{{ $itemDef['label'] ?? 'Item' }}</strong>
                    <button type="button" class="mx-btn mx-btn-soft mx-btn-sm" data-mx-remove>Remove</button>
                </div>
                <div class="mx-row-grid">
                    @foreach ($itemDef['fields'] as $field)
                        <div @class(['mx-field', 'mx-field-wide' => ($field['type'] ?? 'text') === 'textarea'])>
                            <label for="item-__I__-{{ $field['name'] }}">{{ $field['label'] }}@if (! empty($field['required'])) <span aria-hidden="true">*</span>@endif</label>
                            {{ $input(['required' => false] + $field, "items[__I__][{$field['name']}]", "item-__I__-{$field['name']}", null) }}
                        </div>
                    @endforeach
                </div>
            </div>
        </template>
        <p style="margin:0 0 20px;">
            <button type="button" class="mx-btn mx-btn-soft mx-btn-sm" data-mx-add>+ Add {{ strtolower($itemDef['label'] ?? 'item') }}</button>
            <span class="mx-muted" style="font-size:13px;margin-left:8px;">Fields marked * are needed for each {{ strtolower($itemDef['label'] ?? 'item') }}. Empty rows are left out.</span>
        </p>
    @endif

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
            @elseif ($type === 'files')
                <label for="f-{{ $name }}">{{ $field['label'] }}</label>
                @php $files = array_values((array) ($data[$name] ?? [])); @endphp
                @if ($files)
                    <ul style="list-style:none; padding:0; margin:0 0 10px;">
                        @foreach ($files as $i => $file)
                            <li style="margin-bottom:6px;">
                                <a href="{{ route('medixa.patients.sections.download', [$patient, $sectionKey, $name, $i]) }}">{{ $file['name'] }}</a>
                                <label style="display:inline; font-weight:400; margin-left:10px;">
                                    <input type="checkbox" name="remove_{{ $name }}[]" value="{{ $i }}"> Remove
                                </label>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <input type="file" id="f-{{ $name }}" name="{{ $name }}[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                <p class="mx-muted" style="font-size:13px; margin:6px 0 0;">PDF, JPG, PNG, DOC or DOCX, up to 10 MB each.</p>
            @else
                <label for="f-{{ $name }}">{{ $field['label'] }}@if ($required) <span aria-hidden="true">*</span>@endif</label>
                {{ $input($field, $name, 'f-'.$name, $value) }}
            @endif
        </div>
    @endforeach

    <button type="submit" class="mx-btn mx-btn-primary">Save {{ strtolower($def['label'] ?? 'section') }}</button>
</form>

@if ($itemDef)
<script>
    (function () {
        var rows = document.querySelector('[data-mx-rows]');
        var template = document.querySelector('[data-mx-template]');
        var next = rows.querySelectorAll('[data-mx-row]').length;
        document.querySelector('[data-mx-add]').addEventListener('click', function () {
            var html = template.innerHTML.replace(/__I__/g, String(next++));
            rows.insertAdjacentHTML('beforeend', html);
            var added = rows.lastElementChild.querySelector('input, select, textarea');
            if (added) { added.focus(); }
        });
        rows.addEventListener('click', function (event) {
            var button = event.target.closest('[data-mx-remove]');
            if (button) { button.closest('[data-mx-row]').remove(); }
        });
    })();
</script>
@endif
@endsection
