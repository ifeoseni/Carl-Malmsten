@php
    use App\Models\SiteSetting as S;
    use App\Support\Site;

    $title = trim($__env->yieldContent('title')) ?: S::get('meta_title');
    $description = trim($__env->yieldContent('description')) ?: S::get('meta_description');
    $title = html_entity_decode($title, ENT_QUOTES);
    $description = html_entity_decode($description, ENT_QUOTES);
    $canonical = url()->current();
    $bookLabel = S::get('booking_label') ?: 'Book a Session';
    $here = '/'.trim(request()->path(), '/');
    $isHere = fn (string $url) => rtrim($url, '/') === rtrim($here, '/');
    $links = $headerMenu->reject(fn ($item) => in_array($item->url, ['#', '#book'], true));
@endphp
<!DOCTYPE html>
<html lang="en-CA" class="no-js">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    @if(! app()->isProduction() || trim($__env->yieldContent('noindex')))
        <meta name="robots" content="noindex, nofollow">
    @endif
    @php
        $content = ($page ?? null) instanceof \App\Models\Page ? $page : null;
        $share = \App\Support\Seo::shareImage($content);
    @endphp
    <meta property="og:type" content="{{ $content?->type === 'resource' ? 'article' : 'website' }}">
    <meta property="og:site_name" content="{{ S::get('brand_name') }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="en_CA">
    <meta property="og:image" content="{{ $share['url'] }}">
    @if($share['width'])
        <meta property="og:image:width" content="{{ $share['width'] }}">
        <meta property="og:image:height" content="{{ $share['height'] }}">
    @endif
    <meta property="og:image:alt" content="{{ $share['alt'] }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $share['url'] }}">
    @if($content?->type === 'resource' && $content->published_at)
        <meta property="article:published_time" content="{{ $content->published_at->toIso8601String() }}">
    @endif
    <meta name="theme-color" content="{{ S::get('color_charcoal') }}">
    <link rel="icon" href="{{ S::image('favicon') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @if($verify = S::get('google_site_verification'))
        <meta name="google-site-verification" content="{{ $verify }}">
    @endif
    @if(S::get('structured_data') === '1')
        <script type="application/ld+json">{!! \App\Support\Seo::structuredData($title, $description, $content) !!}</script>
    @endif
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <style>
        :root {
            --charcoal: {{ S::get('color_charcoal') }};
            --ivory: {{ S::get('color_ivory') }};
            --ink: {{ S::get('color_ink') }};
            --bronze: {{ S::get('color_bronze') }};
            --deep-bronze: {{ S::get('color_deep_bronze') }};
            --forest: {{ S::get('color_forest') }};
        }
    </style>
    <script>document.documentElement.classList.replace('no-js', 'js');</script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>

@yield('banner')

<header class="site-header">
    <div class="wrap header-row">
        <a href="{{ route('home') }}" class="brand">
            @if($logo = S::image('logo'))
                <img class="brand-mark" src="{{ $logo }}" alt="">
            @else
                @include('site.partials.psi')
            @endif
            <span class="brand-text">
                <span class="brand-name">{{ S::get('brand_name') }}<span class="sr">, </span> <span class="brand-cred">{{ S::get('brand_credentials') }}</span></span>
                <span class="brand-tagline">{{ S::get('brand_tagline') }}</span>
            </span>
        </a>


        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <span class="bars" aria-hidden="true"></span><span class="sr">Menu</span>
        </button>

        <nav class="site-nav" id="site-nav" aria-label="Primary">
            <ul>
                @foreach($links as $item)
                    @if($item->url === '#the-work')
                        <li>
                            <details class="work">
                                <summary class="nav-link @if($workLinks->contains(fn ($c) => $isHere($c->url))) is-current @endif">{{ $item->label }}@include('site.partials.icon', ['name' => 'chevron'])</summary>
                                <ul>
                                    @foreach($workLinks as $card)
                                        <li><a href="{{ $card->url }}" @if($isHere($card->url)) aria-current="page" @endif>{{ $card->title }}</a></li>
                                    @endforeach
                                </ul>
                            </details>
                        </li>
                    @else
                        <li><a class="nav-link" href="{{ $item->url }}" @if($isHere($item->url)) aria-current="page" @endif>{{ $item->label }}</a></li>
                    @endif
                @endforeach
                @if($hasResources)
                    <li><a class="nav-link" href="{{ route('resources') }}" @if(request()->routeIs('resources*')) aria-current="page" @endif>Resources</a></li>
                @endif
            </ul>
        </nav>

        <a class="btn btn-small header-book" href="{{ Site::bookLink() }}" aria-label="{{ $bookLabel }}"><span class="long">{{ $bookLabel }}</span><span class="short" aria-hidden="true">Book</span></a>
    </div>
</header>

<main id="main">
    @yield('content')
    @if(! request()->routeIs('privacy', 'terms', 'admin.*', 'book*'))
        @include('site.partials.share')
    @endif
</main>

<footer class="site-footer">
    <div class="wrap footer-row">
        <div class="footer-id">
            @include('site.partials.psi')
            <div>
                <p class="footer-name">{{ S::get('brand_name') }}, {{ S::get('brand_credentials') }}</p>
                <p>{{ S::get('brand_tagline') }}</p>
                <p>{{ S::get('brand_location') }}</p>
                @if($address = S::get('contact_address'))<p>{!! nl2br(e($address)) !!}</p>@endif
                @if($email = S::get('contact_email'))<p><a href="mailto:{{ $email }}"><span>{{ \Illuminate\Support\Str::before($email, '@') }}<wbr>&#64;{{ \Illuminate\Support\Str::after($email, '@') }}</span></a></p>@endif
                @if($phone = S::get('contact_phone'))<p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a></p>@endif
            </div>
        </div>
        <nav aria-labelledby="footer-work">
            <h2 id="footer-work">The Work</h2>
            <ul>
                @foreach($workLinks as $card)<li><a href="{{ $card->url }}">{{ $card->title }}</a></li>@endforeach
            </ul>
        </nav>
        <nav aria-labelledby="footer-info">
            <h2 id="footer-info">Information</h2>
            <ul>
                <li><a href="{{ route('about') }}">About</a></li>
                <li><a href="{{ route('fees') }}">Fees &amp; Booking</a></li>
                @if($hasResources)<li><a href="{{ route('resources') }}">Resources</a></li>@endif
                <li><a href="{{ Site::bookLink() }}">{{ $bookLabel }}</a></li>
            </ul>
        </nav>
    </div>
    <div class="wrap footer-base">
        <p>© {{ date('Y') }} {{ S::get('brand_name') }}</p>
        <ul>
            @foreach($footerMenu->reject(fn ($item) => $item->url === '#') as $item)
                <li><a href="{{ $item->url }}">{{ $item->label }}</a></li>
            @endforeach
        </ul>
    </div>
</footer>
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>
