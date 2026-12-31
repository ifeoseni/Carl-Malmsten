@extends('layouts.site')

@php
    use App\Models\SiteSetting as S;
    $areas = array_filter(array_map('trim', explode("\n", S::get($p.'_areas'))));
    $others = \App\Models\ServiceCard::where('is_active', true)->orderBy('order')->get()->reject(fn ($c) => rtrim($c->url, '/') === '/'.request()->path());
@endphp

@section('title', S::get($p.'_meta_title'))
@section('description', S::get($p.'_meta_description'))

@section('content')
<header class="page-head">
    <div class="wrap head-grid">
        <div>
            <h1>{{ S::get($p.'_h1') }}</h1>
            <p class="page-lead">{{ S::get($p.'_lead') }}</p>
            @include('site.partials.book')
        </div>
        @if(\App\Support\Imagery::exists($p))
            @php $src = fn (string $size) => asset(\App\Support\Imagery::path($p, $size)); @endphp
            <div class="head-photo">
                <img src="{{ $src('800') }}" srcset="{{ $src('480') }} 480w, {{ $src('800') }} 800w, {{ $src('1200') }} 1200w" sizes="(min-width: 900px) 600px, (min-width: 460px) 560px, 130vw" width="800" height="600" alt="{{ config("imagery.slots.$p.alt") }}" class="scene-{{ $p }}" fetchpriority="high" decoding="async">
            </div>
        @endif
    </div>
    @include('site.partials.art', ['name' => 'ridges'])
</header>

<div class="section">
    <div class="wrap">
        <p class="intro">{{ S::get($p.'_intro') }}</p>

        <section class="row areas-row" aria-labelledby="areas">
            <h2 id="areas">Areas we can explore</h2>
            <ul class="areas">
                @foreach($areas as $area)<li>{{ $area }}</li>@endforeach
            </ul>
        </section>

        <section class="panel" aria-labelledby="how">
            <div class="split">
                <h2 id="how">How we work</h2>
                <div class="prose">
                    <p>{{ S::get($p.'_how') }}</p>
                    @include('site.partials.book')
                </div>
            </div>
        </section>

        @if($related->isNotEmpty())
            <section class="split row" aria-labelledby="related">
                <h2 id="related">Further reading</h2>
                @include('site.partials.resource-list', ['items' => $related])
            </section>
        @endif

        <section class="split row" aria-labelledby="other">
            <h2 id="other">Our other services</h2>
            <ul class="entry-list">
                @foreach($others as $card)
                    <li><a href="{{ $card->url }}"><span class="entry-title">{{ $card->title }}</span><span class="entry-summary">{{ $card->description }}</span></a></li>
                @endforeach
            </ul>
        </section>
    </div>
</div>
@endsection
