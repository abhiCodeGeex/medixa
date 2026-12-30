{{-- Line icon for the public site: @include('mavira.site.partials.icon', ['name' => 'lock']) --}}
@php
    $mvIcons = [
        'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 19c0-3.3 2.7-5.6 6-5.6s6 2.3 6 5.6"/><path d="M15.5 5.2a3 3 0 0 1 0 5.6M17.5 14c2.1.7 3.5 2.6 3.5 5"/>',
        'user' => '<circle cx="12" cy="8" r="3.6"/><path d="M5 20c0-3.9 3.1-6.5 7-6.5s7 2.6 7 6.5"/>',
        'user-plus' => '<circle cx="10" cy="8" r="3.6"/><path d="M3 20c0-3.9 3.1-6.5 7-6.5 1.3 0 2.5.3 3.5.8"/><path d="M18 14v6M15 17h6"/>',
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3M12 14.5v2"/>',
        'refresh' => '<path d="M20 11a8 8 0 0 0-14.3-4L4 9M4 4v5h5M4 13a8 8 0 0 0 14.3 4L20 15M20 20v-5h-5"/>',
        'phone' => '<rect x="7" y="2.5" width="10" height="19" rx="2.4"/><path d="M11 18.5h2"/>',
        'qr' => '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h2v2h-2zM18 14h2M20 17v3h-3M14 19v1"/>',
        'nfc' => '<path d="M6 9.5a5 5 0 0 1 0 5M10 7a9 9 0 0 1 0 10M14 4.500a14 14 0 0 1 0 15"/>',
        'card' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.500" cy="11" r="2"/><path d="M5.500 16c.4-1.500 1.600-2.300 3-2.300s2.600.8 3 2.300M14.500 10H18M14.500 14H18"/>',
        'key' => '<circle cx="8" cy="15.500" r="4.200"/><path d="M11 12.500 20 3.500M16.500 7l3 3"/>',
        'shield' => '<path d="M12 3 5 5.500V11c0 4.700 2.900 8.200 7 10 4.100-1.800 7-5.300 7-10V5.500z"/><path d="M12 8.500v6M9 11.500h6"/>',
        'sticker' => '<path d="M20 12a8 8 0 1 0-8 8z"/><path d="M20 12h-4a4 4 0 0 0-4 4v4"/>',
        'cross' => '<path d="M9.500 4h5v5.500H20v5h-5.500V20h-5v-5.500H4v-5h5.500z"/>',
        'heart' => '<path d="M12 20S4 15 4 9.300A4.300 4.300 0 0 1 12 7a4.300 4.300 0 0 1 8 2.300C20 15 12 20 12 20z"/>',
        'school' => '<path d="m2.500 9.500 9.500-4.500 9.500 4.500L12 14z"/><path d="M6.500 11.500V16c1.500 1.300 3.400 2 5.500 2s4-.7 5.500-2v-4.500"/>',
        'check' => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'play' => '<path d="M8 5.500v13l10.500-6.500z" fill="currentColor"/>',
        'arrow' => '<path d="M4 12h16M14 6l6 6-6 6"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'pill' => '<rect x="3" y="8.500" width="18" height="7" rx="3.500"/><path d="M12 8.500v7"/>',
        'alert' => '<path d="M12 4 2.500 20h19z"/><path d="M12 10v4.500M12 17v.5"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    ];
@endphp
<svg class="mv-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.800" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $mvIcons[$name] ?? '' !!}</svg>
