{{-- Read-only data of one section (list items + plain fields). Expects $participant, $key, $s (from ParticipantController::sectionsFor). --}}
@php $itemFields = $s['def']['items']['fields'] ?? []; @endphp
@if ($s['is_list'])
    @if ($s['items'] === [])
        <p class="mx-muted" style="margin:0 0 8px;">None recorded.</p>
    @else
        <ul class="mx-items">
            @foreach ($s['items'] as $item)
                <li class="mx-item">
                    @foreach ($itemFields as $i => $field)
                        @php $display = \App\Services\Medixa\SectionPresenter::display($field['type'] ?? 'text', $item[$field['name']] ?? null); @endphp
                        @if ($display !== null)
                            @if ($i === 0)
                                <div class="mx-item-title">{{ $display }}</div>
                            @else
                                <div class="mx-item-row"><span>{{ $field['label'] }}:</span> {{ $display }}</div>
                            @endif
                        @endif
                    @endforeach
                </li>
            @endforeach
        </ul>
    @endif
@endif

@if (! empty($s['def']['fields']))
<dl class="mx-dl" @if ($s['is_list']) style="margin-top:12px;" @endif>
    @foreach ($s['def']['fields'] as $field)
        @php $value = $s['data'][$field['name']] ?? null; $type = $field['type'] ?? 'text'; @endphp
        <dt>{{ $field['label'] }}</dt>
        <dd>
            @if ($type === 'boolean')
                {{ $value === null ? '—' : ($value ? 'Yes' : 'No') }}
            @elseif ($type === 'files')
                @if (empty($value))
                    —
                @else
                    <ul class="mx-files">
                        @foreach (array_values((array) $value) as $i => $file)
                            <li><a href="{{ route('medixa.participants.sections.download', [$participant, $key, $field['name'], $i]) }}">{{ $file['name'] ?? 'File '.($i + 1) }}</a>
                                <span class="mx-muted" style="font-size:12px;">({{ number_format(($file['size'] ?? 0) / 1024, 0) }} KB)</span></li>
                        @endforeach
                    </ul>
                @endif
            @elseif ($type === 'date' && filled($value))
                {{ \Illuminate\Support\Carbon::parse($value)->format('j M Y') }}
            @else
                <span class="mx-val">{{ filled($value) ? $value : '—' }}</span>
            @endif
        </dd>
    @endforeach
</dl>
@endif
