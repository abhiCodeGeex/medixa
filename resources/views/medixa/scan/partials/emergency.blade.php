{{-- Public scan cards: the sections ticked Public. Needs $cards from ScanController::publicCards() (SectionPresenter::card()). --}}
<div class="mx-scan-cards">
    @forelse ($cards as $card)
        <section @class(['mx-card', 'mx-scan-card', 'mx-scan-card-'.$card['tone'] => $card['tone']])>
            <h2>{{ $card['label'] }}@if ($card['list'] && $card['count']) ({{ $card['count'] }})@endif</h2>
            @foreach ($card['items'] as $item)
                <div class="mx-scan-item">
                    @foreach ($item as $i => $field)
                        @if ($i === 0)
                            <strong>{!! nl2br(e($field['value'])) !!}</strong>
                        @else
                            <div><span class="mx-scan-item-label">{{ $field['label'] }}:</span> {!! nl2br(e($field['value'])) !!}</div>
                        @endif
                    @endforeach
                </div>
            @endforeach
            @if ($card['fields'])
                <dl>
                    @foreach ($card['fields'] as $field)
                        <dt>{{ $field['label'] }}</dt>
                        <dd>{!! nl2br(e($field['value'])) !!}</dd>
                    @endforeach
                </dl>
            @elseif (! $card['items'])
                <p class="mx-muted">Nothing recorded.</p>
            @endif
        </section>
    @empty
        <p class="mx-muted">No information has been shared publicly for this participant.</p>
    @endforelse
</div>
