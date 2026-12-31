@extends('layouts.site')

@php
    use App\Models\SiteSetting as S;
    $portrait = S::image('hero_image');
    $kind = fn ($url) => str_contains($url, 'couples') ? 'couples' : (str_contains($url, 'mens') ? 'men' : 'individual');
@endphp

@section('content')
<section class="hero {{ $portrait ? 'hero-split' : 'hero-text-only' }}">
    <div class="wrap hero-grid">
        <div class="hero-copy">
            <p class="hero-eyebrow">{{ S::get('home_eyebrow') }}</p>
            <h1>@foreach(explode("\n", S::get('hero_title')) as $line)<span>{{ $line }}</span> @endforeach</h1>
            <p class="hero-lead">{{ S::get('hero_text') }}</p>
            @include('site.partials.book')
        </div>
        @if($portrait)
            <figure class="hero-portrait">
                <img src="{{ $portrait }}" alt="{{ S::get('hero_image_alt') }}" width="446" height="800" fetchpriority="high">
            </figure>
        @endif
    </div>
    @include('site.partials.art', ['name' => 'ridges'])
</section>

<section class="section" id="support" aria-labelledby="support-title">
    <div class="wrap">
        <h2 id="support-title" class="centred">{{ S::get('services_title') }}</h2>
        <ul class="services">
            @foreach($services as $card)
                <li>
                    <a class="service" href="{{ $card->url }}">
                        <span class="plate">
                            @if(\App\Support\Imagery::exists($kind($card->url)))
                                @include('site.partials.photo', ['slot' => $kind($card->url), 'alt' => '', 'sizes' => '(min-width: 900px) 380px, 100vw'])
                            @elseif($icon = $card->iconUrl())
                                <img src="{{ $icon }}" alt="">
                            @else
                                @include('site.partials.art', ['name' => $kind($card->url)])
                            @endif
                        </span>
                        <span class="service-body">
                            <h3>{{ $card->title }}</h3>
                            <p>{{ $card->description }}</p>
                            <span class="more" aria-hidden="true">@include('site.partials.icon', ['name' => 'arrow'])</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>

@if(\App\Support\Imagery::exists('approach'))
    <div class="wrap scene-wide">@include('site.partials.photo', ['slot' => 'approach'])</div>
@endif

<section class="section section-ruled">
    <div class="wrap meet">
        <div class="meet-copy">
            <h2>{{ S::get('about_title') }}</h2>
            <p class="designation">{{ S::get('about_page_lead') }}</p>
            <p>{{ S::get('about_text') }}</p>
            <a class="btn btn-forest" href="{{ route('about') }}">{{ S::get('about_link') }} @include('site.partials.icon', ['name' => 'arrow'])</a>
        </div>
        <div class="approach">
            <h2 class="approach-title">{{ S::get('home_approach_title') }}</h2>
            <dl>
                @foreach(['functional', 'integrative', 'collaborative'] as $key)
                    <div>
                        <dt>@include('site.partials.icon', ['name' => $key])<span>{{ S::get('home_'.$key.'_title') }}</span></dt>
                        <dd>{{ S::get('home_'.$key.'_text') }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>
</section>

@include('site.partials.closing')
@endsection
