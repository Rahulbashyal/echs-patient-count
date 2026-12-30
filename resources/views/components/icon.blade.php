@props(['name', 'class' => 'h-5 w-5'])

@php
    $icons = [
        'home' => '<path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-4.5v-6h-5v6H5a1 1 0 0 1-1-1z"/>',
        'pulse' => '<path d="M3 12h4l2.5-6 4 12 2.5-6h5"/>',
        'ledger' => '<path d="M7 3.5h10a2 2 0 0 1 2 2V20l-2.5-1.5L14 20l-2-1.5L10 20l-2.5-1.5L5 20V5.5a2 2 0 0 1 2-2z"/><path d="M9 8.5h6M9 12.5h6"/>',
        'bars' => '<path d="M5 20v-9M12 20V4M19 20v-7"/>',
        'users' => '<circle cx="10.5" cy="8" r="3.5"/><path d="M4 19.5v-1.2a4 4 0 0 1 4-4h5a4 4 0 0 1 4 4v1.2"/><path d="M17.5 13.2a3.4 3.4 0 0 1 3.5 3.4v1.4"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="16" rx="3"/><path d="M8 3v4M16 3v4M3.5 10.5h17"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
        'logout' => '<path d="M9 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3"/><path d="M15 8l4 4-4 4M19 12H9"/>',
        'chevron-left' => '<path d="M14.5 6 8.5 12l6 6"/>',
        'chevron-right' => '<path d="M9.5 6l6 6-6 6"/>',
        'chevron-down' => '<path d="M6 9.5l6 6 6-6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'alert' => '<path d="M12 4 2.8 19.5h18.4z"/><path d="M12 10v4M12 16.75v.25"/>',
        'download' => '<path d="M12 4v11M7.5 11l4.5 4.5L16.5 11M5 19.5h14"/>',
        'printer' => '<path d="M7 9V4h10v5"/><path d="M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><rect x="7" y="14" width="10" height="6" rx="1.5"/>',
        'pencil' => '<path d="M4 20h4L19 9a2.1 2.1 0 0 0-3-3L5 17z"/><path d="M14.5 7.5l3 3"/>',
        'trash' => '<path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 12.5h9l1-12.5M10 11v5M14 11v5"/>',
        'key' => '<circle cx="8" cy="15" r="3.5"/><path d="M10.5 12.5 19 4M15.5 7.5l2.5 2.5"/>',
        'power' => '<path d="M12 4v8"/><path d="M6.5 7.5a8 8 0 1 0 11 0"/>',
        'bell' => '<path d="M6 16V11a6 6 0 1 1 12 0v5l1.5 2h-15z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'moon' => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/>',
        'sparkle' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 16.5v3M17.5 18h3"/>',
    ];
@endphp

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    {!! $icons[$name] ?? '' !!}
</svg>
