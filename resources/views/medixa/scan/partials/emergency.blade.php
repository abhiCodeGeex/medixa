{{-- Public emergency cards. Needs $cards from ScanController::emergencyCards(). --}}
<div class="mx-scan-cards">
    @forelse ($cards as $card)
        <section class="mx-card mx-scan-card">
            <h2>{{ $card['label'] }}</h2>
            @if ($card['fields'])
                <dl>
                    @foreach ($card['fields'] as $field)
                        <dt>{{ $field['label'] }}</dt>
                        <dd>{!! nl2br(e($field['value'])) !!}</dd>
                    @endforeach
                </dl>
            @else
                <p class="mx-muted">Nothing recorded.</p>
            @endif
        </section>
    @empty
        <p class="mx-muted">No emergency information has been shared for this participant.</p>
    @endforelse
</div>
