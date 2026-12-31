@php
    // Flat line art and ridge layers drawn for this site. Decorative only.
@endphp
@if($name === 'ridges')
<svg class="ridges" viewBox="0 0 1440 240" preserveAspectRatio="none" aria-hidden="true" focusable="false">
    <path class="ridge-3" d="M0 148 96 122l70 14 118-62 92 44 84-20 126 56 108-40 96 18 132-84 104 58 88-22 118 46 112-58 96 30V240H0Z"/>
    <path class="ridge-2" d="M0 188 132 150l94 24 128-46 116 52 138-30 120 40 154-58 124 46 132-34 110 30 92-28 100 20V240H0Z"/>
    <path class="ridge-1" d="M0 214c120-22 236 8 360-6s210-30 336-14 232 30 372 10 250-14 372-2V240H0Z"/>
    <path class="ridge-line" d="M0 148 96 122l70 14 118-62 92 44 84-20 126 56 108-40 96 18 132-84 104 58 88-22 118 46 112-58 96 30"/>
</svg>
@elseif($name === 'individual')
<svg class="art" viewBox="0 0 240 140" aria-hidden="true" focusable="false">
    <circle class="art-sun" cx="178" cy="42" r="17"/>
    <path d="M22 118h196"/>
    <path d="M88 118c-6-2-8-18 8-20 12-3 42-3 52 1 12 4 10 17 0 19Z"/>
    <path d="M97 97c-4-4-2-17 12-18 10-2 26-1 32 3 7 5 4 15-4 16-12 2-30 2-40-1Z"/>
    <path d="M107 78c-4-4-2-13 9-14 8-1 17 0 20 4s1 10-6 11c-8 2-18 2-23-1Z"/>
    <ellipse cx="121" cy="55" rx="9" ry="7"/>
    <path d="M36 128h62M140 128h64" opacity=".5"/>
</svg>
@elseif($name === 'couples')
<svg class="art" viewBox="0 0 240 140" aria-hidden="true" focusable="false">
    <circle class="art-sun" cx="120" cy="66" r="12"/>
    <circle cx="98" cy="66" r="40"/>
    <circle cx="142" cy="66" r="40"/>
    <path d="M22 118h196M48 128h62M132 128h60" opacity=".5"/>
</svg>
@else
<svg class="art" viewBox="0 0 240 140" aria-hidden="true" focusable="false">
    <circle class="art-sun" cx="170" cy="38" r="15"/>
    <path d="M22 118 82 44l26 34 24-44 56 70 12-12 18 26Z"/>
    <path d="m70 59 12 9 8-7 7 8M118 60l14 10 9-9 10 9" opacity=".6"/>
    <path d="M40 128h70M134 128h62" opacity=".5"/>
</svg>
@endif
