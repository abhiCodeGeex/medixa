{{-- Participant photo or initials circle. Params: $participant, $size (px, default 44). --}}
@php
    $avatarSize = (int) ($size ?? 44);
    $avatarUrl = $participant->photoUrl();
@endphp
<span class="mx-avatar" style="width:{{ $avatarSize }}px;height:{{ $avatarSize }}px;font-size:{{ max(12, (int) round($avatarSize * 0.38)) }}px;display:inline-flex;align-items:center;justify-content:center;flex:none;border-radius:50%;overflow:hidden;background:#e6eef9;color:var(--mx-navy, #183E55);font-weight:700;">
    @if ($avatarUrl)
        <img src="{{ $avatarUrl }}" alt="Photo of {{ $participant->full_name }}" loading="lazy" style="width:100%;height:100%;object-fit:cover;display:block;">
    @else
        <span aria-hidden="true">{{ $participant->initials() }}</span>
    @endif
</span>
