@php
    $paths = [
        'individual' => '<circle cx="24" cy="14" r="7"/><path d="M10 40c0-8 6-14 14-14s14 6 14 14"/>',
        'couples' => '<circle cx="18" cy="24" r="11"/><circle cx="30" cy="24" r="11"/>',
        'men' => '<path d="M4 38 18 14l8 13 5-7 13 18Z"/>',
        'functional' => '<path d="M24 42V24M24 26C24 16 17 10 8 10c0 10 6 16 16 16ZM24 22c0-8 6-14 16-14 0 9-6 14-16 14Z"/>',
        'integrative' => '<circle cx="24" cy="15" r="9"/><circle cx="16" cy="30" r="9"/><circle cx="32" cy="30" r="9"/>',
        'collaborative' => '<circle cx="16" cy="17" r="6"/><circle cx="33" cy="17" r="6"/><path d="M5 38c0-7 5-12 11-12s11 5 11 12M27 28c2-1 4-2 6-2 6 0 11 5 11 12"/>',
        'chevron' => '<path d="m14 20 10 10 10-10"/>',
        'arrow' => '<path d="M8 24h31M28 13l11 11-11 11"/>',
    ];
@endphp
<svg class="icon icon-{{ $name }}" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="{{ in_array($name, ['chevron', 'arrow']) ? 3.5 : 1.75 }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $paths[$name] ?? $paths['individual'] !!}</svg>
