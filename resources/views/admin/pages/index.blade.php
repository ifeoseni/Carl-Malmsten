@extends('admin.layouts.admin')
@section('title', 'Pages & Resources')

@section('content')
    <h1 class="page">Pages &amp; Resources</h1>
    <p class="toolbar">
        <a class="button button-primary" href="{{ route('admin.pages.create', ['type' => 'resource']) }}">+ Write an article</a>
        <a class="button" href="{{ route('admin.pages.create', ['type' => 'landing']) }}">+ New landing page</a>
    </p>

    <form class="toolbar" method="GET" action="{{ route('admin.pages.index') }}" role="search">
        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search by title" aria-label="Search by title" style="max-width:260px">
        <select name="type" aria-label="Kind" style="width:auto">
            <option value="">All kinds</option>
            <option value="resource" @selected($filters['type'] === 'resource')>Articles</option>
            <option value="landing" @selected($filters['type'] === 'landing')>Landing pages</option>
        </select>
        <select name="status" aria-label="Status" style="width:auto">
            <option value="">Published and drafts</option>
            <option value="published" @selected($filters['status'] === 'published')>Published</option>
            <option value="draft" @selected($filters['status'] === 'draft')>Drafts</option>
        </select>
        <button class="button" type="submit">Search</button>
        @if(array_filter($filters))<a href="{{ route('admin.pages.index') }}">Clear</a>@endif
    </form>

    <div class="postbox">
        <div class="inside">
            @if($pages->isEmpty())
                <p>{{ array_filter($filters) ? 'Nothing matches that search.' : 'Nothing yet. Drafts stay private until you publish them. The Resources menu link appears on the website with the first published article.' }}</p>
            @else
                @include('admin.partials.page-list')
                <nav class="pager" aria-label="Pages of results">
                    <span>Showing {{ $pages->firstItem() }} to {{ $pages->lastItem() }} of {{ $pages->total() }}</span>
                    @if($pages->lastPage() > 1)
                        <span class="numbers">
                            @if(! $pages->onFirstPage())<a class="button" href="{{ $pages->previousPageUrl() }}">← Previous</a>@endif
                            @foreach($pages->getUrlRange(max(1, $pages->currentPage() - 2), min($pages->lastPage(), $pages->currentPage() + 2)) as $number => $link)
                                <a class="button {{ $number === $pages->currentPage() ? 'button-primary' : '' }}" href="{{ $link }}" @if($number === $pages->currentPage()) aria-current="page" @endif>{{ $number }}</a>
                            @endforeach
                            @if($pages->hasMorePages())<a class="button" href="{{ $pages->nextPageUrl() }}">Next →</a>@endif
                        </span>
                    @endif
                </nav>
            @endif
        </div>
    </div>
@endsection
