{{--
    Web link buttons - one partial for every profile type (exhibit draws it at its
    tiles_order position, the rest in show.blade's fixed flow).

    Legacy (mobile/index.php:1026, exhibit_mobile.php:491) drew a button whenever "Add Button"
    was ticked, with or without a URL: clients add the buttons as placeholders and fill the
    addresses in later. A placeholder is drawn the same but is not a link (legacy's empty
    href reopened the page in a new tab).
--}}
@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Weblink> $weblinks */
    $shownWeblinks = $weblinks->filter(fn ($w): bool => $w->isShown());
@endphp
@if ($shownWeblinks->isNotEmpty())
    <div class="tile-grid" style="display:block;">
        @foreach ($shownWeblinks as $weblink)
            @php
                $color = trim((string) ($weblink->link_button_color ?: '007A01'));
                $color = str_starts_with($color, '#') ? $color : '#'.$color;
                $align = in_array($weblink->link_button_align, ['left', 'center', 'right'], true)
                    ? $weblink->link_button_align
                    : 'left';
                $href = $weblink->href();
                $label = $weblink->link_button_text ?: 'Open link';
            @endphp
            @if ($href !== null)
                <a
                    class="btn btn-weblink"
                    href="{{ $href }}"
                    target="_blank"
                    rel="noopener"
                    style="background-color:{{ $color }};text-align:{{ $align }};"
                >{{ $label }}</a>
            @else
                <span
                    class="btn btn-weblink sl-weblink-placeholder"
                    role="link"
                    aria-disabled="true"
                    style="background-color:{{ $color }};text-align:{{ $align }};cursor:default;"
                >{{ $label }}</span>
            @endif
        @endforeach
    </div>
@endif
