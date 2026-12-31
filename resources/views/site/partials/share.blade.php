{{-- Plain links: nothing is sent to any of these services until the visitor chooses one. --}}
@php
    $u = rawurlencode($canonical);
    $t = rawurlencode($title);
    $targets = [
        'Facebook' => "https://www.facebook.com/sharer/sharer.php?u=$u",
        'LinkedIn' => "https://www.linkedin.com/sharing/share-offsite/?url=$u",
        'X' => "https://twitter.com/intent/tweet?url=$u&text=$t",
        'WhatsApp' => "https://wa.me/?text=$t%20$u",
    ];
@endphp
<section class="share" aria-labelledby="share">
    <div class="wrap">
        <h2 id="share">Share this page</h2>
        <ul>
            @foreach($targets as $label => $href)
                <li><a href="{{ $href }}" target="_blank" rel="noopener noreferrer">{{ $label }}<span class="sr"> (opens in a new tab)</span></a></li>
            @endforeach
            <li><a href="mailto:?subject={{ $t }}&body={{ $u }}">Email</a></li>
            <li><button type="button" data-copy="{{ $canonical }}">Copy link</button></li>
        </ul>
        <p id="share-status" role="status"></p>
    </div>
</section>
