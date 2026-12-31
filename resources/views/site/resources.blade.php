@extends('layouts.site')

@section('title', \App\Models\SiteSetting::get('resources_meta_title'))
@section('description', \App\Models\SiteSetting::get('resources_meta_description'))

@section('content')
<header class="page-head">
    <div class="wrap narrow">
        <h1>Resources</h1>
        <p class="page-lead">Educational reading. It is general information, not counselling advice.</p>
    </div>
    @include('site.partials.art', ['name' => 'ridges'])
</header>
<div class="section">
    <div class="wrap narrow">
        @include('site.partials.resource-list', ['items' => $resources])
    </div>
</div>
@include('site.partials.closing')
@endsection
