<table class="list cards">
    <thead><tr><th>Title and web address</th><th>Kind</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
        @foreach($pages as $page)
            <tr>
                <td><a href="{{ route('admin.pages.edit', $page) }}"><strong>{{ $page->title }}</strong></a><span class="address">{{ $page->url() }}</span></td>
                <td>{{ $page->type === 'landing' ? 'Landing page' : 'Article' }} · {{ \App\Models\Page::TOPICS[$page->topic] ?? $page->topic }}</td>
                <td><span class="pill {{ $page->is_published ? 'live' : '' }}">{{ $page->is_published ? 'Published' : 'Draft' }}</span></td>
                <td class="actions">
                    <a class="button" href="{{ route('admin.pages.edit', $page) }}">Edit</a>
                    <a class="button" href="{{ route('admin.pages.preview', $page) }}">Preview</a>
                    @if($page->is_published)
                        <a class="button" href="{{ $page->url() }}" target="_blank">View ↗</a>
                        <button type="button" class="button" data-copy="{{ $page->url() }}">Copy link</button>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
