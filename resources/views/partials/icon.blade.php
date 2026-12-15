{{-- Inline icon. Usage: @include('partials.icon', ['ic' => 'bus', 'sz' => 28]). Icons use the current text colour. --}}
@php
    $paths = [
        'bus' => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M3 11h18M7 20v-3M17 20v-3"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-11a7 7 0 0114 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'wheel' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.5"/><path d="M12 3v6.5M4.2 16.5l5.6-3.3M19.8 16.5l-5.6-3.3"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'check' => '<path d="M5 12l5 5 9-10"/>',
        'ok' => '<path d="M4 12l5 5L20 6"/>',
        'moon' => '<path d="M20 14.5A8.5 8.5 0 119.5 4a7 7 0 0010.5 10.5z"/>',
        'tool' => '<path d="M14.7 6.3a4 4 0 005 5L21 13l-8 8-4-4 8-8zM5 19l-2 2"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ];
    $size = $sz ?? 26;
@endphp
<svg class="ic" viewBox="0 0 24 24" width="{{ $size }}" height="{{ $size }}" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$ic] ?? '' !!}</svg>
