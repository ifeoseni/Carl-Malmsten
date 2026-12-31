@extends('layouts.site')

@php use App\Models\SiteSetting as S; @endphp

@section('title', S::get('terms_meta_title'))
@section('description', S::get('terms_meta_description'))

@section('content')
<header class="page-head">
    <div class="wrap narrow"><h1>Terms of use</h1></div>
    @include('site.partials.art', ['name' => 'ridges'])
</header>
<div class="section">
    <div class="wrap narrow prose">
        {!! \Illuminate\Support\Str::markdown(\App\Support\Booking::enabled() ? preg_replace('/## Third-party booking\R\R.*?\R\R/s', '', (string) S::get('terms_body')) : S::get('terms_body'), ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
    </div>
</div>
@endsection
