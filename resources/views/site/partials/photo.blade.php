@php
    use App\Support\Imagery;
    $url = fn (string $size) => asset(Imagery::path($slot, $size));
    $sizes = $sizes ?? '(min-width: 1248px) 1200px, 100vw';
@endphp
<picture class="scene scene-{{ $slot }}">
    <source media="(min-width: 720px)" srcset="{{ $url('800') }} 800w, {{ $url('1200') }} 1200w, {{ $url('1920') }} 1920w" sizes="{{ $sizes }}" width="1200" height="675">
    <img src="{{ $url('800') }}" srcset="{{ $url('480') }} 480w, {{ $url('800') }} 800w" sizes="{{ $sizes }}" width="800" height="600" alt="{{ $alt ?? config("imagery.slots.$slot.alt") }}" @if($eager ?? false) fetchpriority="high" @else loading="lazy" @endif decoding="async">
</picture>
