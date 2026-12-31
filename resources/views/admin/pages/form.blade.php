@extends('admin.layouts.admin')
@php $kind = \App\Models\Page::TYPES[$page->type]; @endphp
@section('title', ($page->exists ? 'Edit ' : 'New ').strtolower($kind))

@section('content')
    <p><a href="{{ route('admin.pages.index') }}">← All pages and articles</a></p>
    <h1 class="page">{{ $page->exists ? 'Edit' : 'New' }} {{ $page->type === 'landing' ? 'landing page' : 'article' }}</h1>

    <form id="page-form" method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" enctype="multipart/form-data">
        @csrf
        @if($page->exists) @method('PUT') @endif
        <input type="hidden" name="type" value="{{ $page->type }}">
        <div class="writing">
            <div>
                <label class="label" for="title">Title</label>
                <input type="text" id="title" class="title-input" name="title" required maxlength="160" value="{{ old('title', $page->title) }}" placeholder="Give it a clear title">

                @php $base = url($page->type !== 'landing' ? 'resources' : (old('topic', $page->topic) === 'menswork' ? 'menswork' : 'programs')).'/'; @endphp
                <p class="permalink">Web address: <span id="permalink" data-base="{{ $base }}" data-root="{{ url('/') }}" @if($page->type === 'landing') data-landing @endif>{{ $base }}{{ old('slug', $page->slug) ?: '…' }}</span>
                    @if($page->exists)<button type="button" class="button" data-copy="{{ $page->url() }}">Copy link</button>@endif
                </p>

                <label class="label" for="summary">Short summary <span class="desc">shown under the title and in lists</span></label>
                <textarea id="summary" name="summary" rows="2" maxlength="500">{{ old('summary', $page->summary) }}</textarea>

                <label class="label" for="body">Your writing</label>
                <textarea id="body" name="body" rows="20" data-editor>{{ old('body', $page->body) }}</textarea>
            </div>

            <aside>
                <div class="postbox">
                    <h2>Publish</h2>
                    <div class="inside">
                        <p>Status: <strong>{{ $page->is_published ? 'Live on the website' : 'Draft, only you can see it' }}</strong></p>
                        <p><label><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published))> Published (visible to everyone)</label></p>
                        <p style="display:flex;gap:8px;flex-wrap:wrap">
                            <button class="button button-primary" type="submit">Save</button>
                            @if($page->exists)
                                <a class="button" href="{{ route('admin.pages.preview', $page) }}">Preview</a>
                                @if($page->is_published)<a class="button" href="{{ $page->url() }}" target="_blank">View ↗</a>@endif
                            @endif
                        </p>
                        <p class="desc">Preview shows the last saved version.</p>
                    </div>
                </div>
                <div class="postbox">
                    <h2>Main picture</h2>
                    <div class="inside">
                        <img id="cover-preview" alt="" style="display:{{ $page->cover ? 'block' : 'none' }};width:100%;border-radius:6px;margin-bottom:8px" @if($page->cover) src="{{ asset($page->cover) }}" @endif>
                        <label class="label" for="cover_file" style="margin-top:0">{{ $page->cover ? 'Replace the picture' : 'Choose a picture' }}</label>
                        <input type="file" id="cover_file" name="cover_file" accept="image/jpeg,image/png,image/webp">
                        <label class="label" for="cover_alt">What the picture shows</label>
                        <input type="text" id="cover_alt" name="cover_alt" maxlength="150" value="{{ old('cover_alt', $page->cover_alt) }}">
                        @if($page->cover)<p style="margin-top:8px"><label><input type="checkbox" name="remove_cover" value="1"> Remove this picture</label></p>@endif
                        <p class="desc">Shown at the top of the page, in lists and when shared. Without one, the topic's scenery is used.</p>
                    </div>
                </div>
                <div class="postbox">
                    <h2>Settings</h2>
                    <div class="inside">
                        <label class="label" for="topic">Topic</label>
                        <select id="topic" name="topic">
                            @foreach(\App\Models\Page::TOPICS as $key => $label)<option value="{{ $key }}" @selected(old('topic', $page->topic) === $key)>{{ $label }}</option>@endforeach
                        </select>
                        <p class="desc">Published articles also appear on the matching service page.</p>
                        <label class="label" for="cta_label">Booking button text</label>
                        <input type="text" id="cta_label" name="cta_label" maxlength="60" value="{{ old('cta_label', $page->cta_label) }}" placeholder="Book a Session">
                    </div>
                </div>
                <details class="postbox" @if($errors->hasAny(['slug', 'meta_title', 'meta_description'])) open @endif>
                    <summary>Google and sharing (optional)</summary>
                    <div class="inside">
                        <label class="label" for="meta_title">Title in Google</label>
                        <input type="text" id="meta_title" name="meta_title" maxlength="160" value="{{ old('meta_title', $page->meta_title) }}" placeholder="Uses your title if empty">
                        <label class="label" for="meta_description">Description in Google</label>
                        <textarea id="meta_description" name="meta_description" rows="3" maxlength="500" placeholder="Uses your summary if empty">{{ old('meta_description', $page->meta_description) }}</textarea>
                        <label class="label" for="slug">Last part of the web address</label>
                        <input type="text" id="slug" name="slug" maxlength="120" value="{{ old('slug', $page->slug) }}" placeholder="Made from the title">
                        <p class="desc">The full address is shown under the title. Changing it breaks links you have already shared.</p>
                        <p><label><input type="checkbox" name="noindex" value="1" @checked(old('noindex', $page->noindex))> Hide from search engines</label></p>
                        <p class="desc">If you change the address of a published page, the old address forwards to the new one.</p>
                    </div>
                </details>
            </aside>
        </div>
    </form>

    @if($page->exists)
        <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" onsubmit="return confirm('Delete this page permanently?')">
            @csrf @method('DELETE')
            <button class="button button-link-delete" type="submit">Delete this {{ $page->type === 'landing' ? 'landing page' : 'article' }}</button>
        </form>
    @endif
@endsection

@section('scripts')
    @include('admin.partials.editor')
    <script>
    (() => {
        // Show the full address as the title or its last part is typed.
        const title = document.getElementById('title'), slug = document.getElementById('slug'), link = document.getElementById('permalink');
        const slugify = (text) => text.normalize('NFD').replace(/[\u{300}-\u{36f}]/gu, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        const show = () => { link.textContent = link.dataset.base + (slugify(slug.value || title.value) || '…'); };
        // A landing page's address depends on its topic.
        if ('landing' in link.dataset) document.getElementById('topic').addEventListener('change', (event) => {
            link.dataset.base = link.dataset.root + (event.target.value === 'menswork' ? '/menswork/' : '/programs/');
            show();
        });
        title.addEventListener('input', show);
        slug.addEventListener('input', show);

        document.getElementById('cover_file').addEventListener('change', (event) => {
            const picture = document.getElementById('cover-preview'), file = event.target.files[0];
            if (file) { picture.src = URL.createObjectURL(file); picture.style.display = 'block'; }
        });

        // Warn before leaving with unsaved writing.
        const form = document.getElementById('page-form');
        let dirty = false;
        setTimeout(() => form.addEventListener('input', () => { dirty = true; }), 500);
        form.addEventListener('submit', () => { dirty = false; });
        window.addEventListener('beforeunload', (event) => { if (dirty) event.preventDefault(); });
    })();
    </script>
@endsection
