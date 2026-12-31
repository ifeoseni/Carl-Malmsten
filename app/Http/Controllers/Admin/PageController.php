<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SiteController;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Support\Images;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function index(Request $request)
    {
        $filters = ['q' => trim((string) $request->query('q')), 'type' => (string) $request->query('type'), 'status' => (string) $request->query('status')];

        $pages = Page::query()
            ->when($filters['q'] !== '', fn ($query) => $query->where('title', 'like', '%'.addcslashes($filters['q'], '%_\\').'%'))
            ->when(isset(Page::TYPES[$filters['type']]), fn ($query) => $query->where('type', $filters['type']))
            ->when(in_array($filters['status'], ['published', 'draft'], true), fn ($query) => $query->where('is_published', $filters['status'] === 'published'))
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate(10)->withQueryString();

        return view('admin.pages.index', compact('pages', 'filters'));
    }

    public function create(Request $request)
    {
        $type = $request->query('type') === 'resource' ? 'resource' : 'landing';

        return view('admin.pages.form', ['page' => new Page(['type' => $type, 'topic' => 'menswork'])]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new Page);
    }

    public function edit(Page $page)
    {
        return view('admin.pages.form', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        return $this->save($request, $page);
    }

    public function destroy(Page $page)
    {
        $page->delete();

        if (str_starts_with((string) $page->cover, 'storage/uploads/')) {
            Storage::disk('public')->delete(substr($page->cover, strlen('storage/')));
        }

        return redirect()->route('admin.pages.index')->with('success', 'Deleted.');
    }

    public function preview(Page $page)
    {
        return SiteController::show($page, preview: true);
    }

    /** A picture to place inside a page or resource; the editor inserts its address at the cursor. */
    public function image(Request $request)
    {
        $request->validate(['image' => 'required|image|mimes:jpg,jpeg,png,webp|max:8192']);

        return response()->json(['url' => '/'.Images::store($request->file('image'))]);
    }

    /** A short video hosted with the site. Longer ones belong on YouTube, which also handles captions. */
    public function video(Request $request)
    {
        $request->validate(['video' => 'required|file|mimetypes:video/mp4,video/webm|max:102400']);

        return response()->json(['url' => '/storage/'.$request->file('video')->store('uploads', 'public')]);
    }

    private function save(Request $request, Page $page)
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title', ''))]);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Page::TYPES))],
            'topic' => ['required', Rule::in(array_keys(Page::TOPICS))],
            'title' => 'required|string|max:160',
            'slug' => ['required', 'max:120', Rule::unique('pages')->where('type', $request->input('type'))->ignore($page->id)],
            'summary' => 'nullable|string|max:500',
            'body' => 'nullable|string|max:50000',
            'cover_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'cover_alt' => 'nullable|required_with:cover_file|string|max:150',
            'cta_label' => 'nullable|string|max:60',
            'meta_title' => 'nullable|string|max:160',
            'meta_description' => 'nullable|string|max:500',
        ]);

        $page->fill($data + ['noindex' => $request->boolean('noindex'), 'is_published' => $request->boolean('is_published')]);

        unset($data['cover_file']);
        $old = $page->cover;

        if ($request->hasFile('cover_file')) {
            $page->cover = Images::store($request->file('cover_file'));
        } elseif ($request->boolean('remove_cover')) {
            $page->cover = null;
        }

        if ($page->is_published) {
            $page->published_at ??= now();
        }

        // A published page that gets a new address keeps sending people from the old one.
        $was = $page->exists && $page->isDirty('slug') && $page->getOriginal('is_published') ? $page->type.'/'.$page->getOriginal('slug') : null;

        $page->save();

        if ($was) {
            $moved = json_decode((string) SiteSetting::get('moved_pages'), true) ?: [];
            SiteSetting::set('moved_pages', json_encode([...$moved, $was => $page->id]), 'general');
        }

        if ($old && $old !== $page->cover && str_starts_with($old, 'storage/uploads/')) {
            Storage::disk('public')->delete(substr($old, strlen('storage/')));
        }

        return redirect()->route('admin.pages.edit', $page)
            ->with('success', $page->is_published ? 'Saved. This page is live.' : 'Saved as a draft. Visitors cannot see it yet.');
    }
}
