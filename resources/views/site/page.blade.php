@extends('layouts.site')

@section('title', $page->meta_title ?: $page->title.' | Carl Malmsten, RCC')
{{-- A string, never null: a null section value would open a buffer that nothing closes. --}}
@section('description', (string) ($page->meta_description ?: $page->summary))
@if($page->noindex || $preview) @section('noindex', '1') @endif

@if($preview)
    @section('banner')
        <p class="preview-banner">Preview: {{ $page->is_published ? 'this page is live.' : 'this draft is visible only to you.' }} <a href="{{ route('admin.pages.edit', $page) }}">Back to editing</a></p>
    @endsection
@endif

@section('content')
@php $picture = $page->picture(); @endphp
<header class="page-head">
    <div class="wrap {{ $picture ? 'head-grid' : 'narrow' }}">
        <div>
            <h1>{{ $page->title }}</h1>
            @if($page->summary)<p class="page-lead">{{ $page->summary }}</p>@endif
            @if($page->type === 'landing')<div>@include('site.partials.book', ['label' => $page->cta_label])</div>@endif
        </div>
        @if($picture)
            <div class="head-photo">
                <img src="{{ $picture['url'] }}" @if($picture['srcset']) srcset="{{ $picture['srcset'] }}" sizes="(min-width: 460px) 560px, 130vw" @endif width="800" height="600" alt="{{ $picture['alt'] }}" fetchpriority="high" decoding="async">
            </div>
        @endif
    </div>
    @include('site.partials.art', ['name' => 'ridges'])
</header>

<article class="section">
    <div class="wrap narrow">
        <div class="prose">{!! $page->bodyHtml() !!}</div>
        <div class="page-end">@include('site.partials.book', ['label' => $page->cta_label])</div>

        @if($related->isNotEmpty())
            <section class="related" aria-labelledby="related">
                <h2 id="related">Further reading</h2>
                @include('site.partials.resource-list', ['items' => $related])
            </section>
        @endif
    </div>
</article>
@endsection
