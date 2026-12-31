@extends('layouts.site')

@php use App\Models\SiteSetting as S; $photo = S::image('about_page_image'); @endphp

@section('title', S::get('about_page_meta_title'))
@section('description', S::get('about_page_meta_description'))

@section('content')
<header class="hero {{ $photo ? 'hero-split' : 'hero-text-only' }}">
    <div class="wrap hero-grid">
        <div class="hero-copy">
            <h1>{{ S::get('about_page_h1') }}</h1>
            <p class="page-lead">{{ S::get('about_page_lead') }}</p>
            @include('site.partials.book')
        </div>
        @if($photo)
            <figure class="hero-portrait">
                <img src="{{ $photo }}" alt="{{ S::get('about_page_image_alt') }}" width="446" height="800" fetchpriority="high">
            </figure>
        @endif
    </div>
    @include('site.partials.art', ['name' => 'ridges'])
</header>

<div class="section">
    <div class="wrap">
        <p class="intro">{{ S::get('about_page_intro') }}</p>

        @if(\App\Support\Imagery::exists('about'))
            <div class="scene-row">@include('site.partials.photo', ['slot' => 'about'])</div>
        @endif

        <section class="split row" aria-labelledby="approach">
            <h2 id="approach">{{ S::get('about_page_approach_title') }}</h2>
            <div class="prose"><p>{{ S::get('about_page_approach') }}</p></div>
        </section>

        <section class="panel" aria-labelledby="process">
            <div class="split">
                <h2 id="process">{{ S::get('about_page_process_title') }}</h2>
                <div class="prose">
                    <p>{{ S::get('about_page_process') }}</p>
                    @include('site.partials.book')
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
