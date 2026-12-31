<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\Images;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CustomizeController extends Controller
{
    /** Booking links send clients elsewhere and search settings cover the whole site: owner only. */
    private function tabs(Request $request): array
    {
        return $request->user()->isOwner() ? config('cms.tabs') : array_diff_key(config('cms.tabs'), array_flip(['booking', 'seo']));
    }

    public function index(Request $request)
    {
        $tabs = $this->tabs($request);
        $active = $request->query('tab', array_key_first($tabs));
        abort_unless(isset($tabs[$active]), 404);

        return view('admin.customize', compact('tabs', 'active'));
    }

    public function update(Request $request, string $tab)
    {
        abort_if(config("cms.tabs.$tab") !== null && ! isset($this->tabs($request)[$tab]), 403);
        $fields = config("cms.tabs.$tab.fields");
        abort_if($fields === null, 404);

        $rules = [];
        foreach ($fields as $key => $field) {
            $rules[$key] = match ($field['type']) {
                'image' => ['nullable', 'image', 'max:8192'],
                'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'url' => ['nullable', 'url:https', 'max:500'],
                'email' => ['nullable', 'email', 'max:255'],
                'links' => ['nullable', 'array', 'max:8'],
                'checkbox' => ['nullable', 'in:0,1'],
                default => ['nullable', 'string', 'max:5000'],
            };
            if ($field['type'] === 'links') {
                $rules["$key.*.label"] = ['nullable', 'string', 'max:80'];
                $rules["$key.*.url"] = ['nullable', "required_with:$key.*.label", 'url:https', 'max:500'];
            }
        }
        $request->validate($rules, [
            '*.*.url.url' => 'Booking links must be full addresses starting with https://',
            '*.*.url.required_with' => 'Add the address for every named booking link, or clear the name.',
        ]);

        foreach ($fields as $key => $field) {
            if ($field['type'] === 'image') {
                if ($request->boolean("reset_$key")) {
                    $this->deleteUpload(SiteSetting::get($key));
                    SiteSetting::set($key, null, $tab);
                } elseif ($request->hasFile($key)) {
                    // The old picture goes only once the new one is stored and saved.
                    $old = SiteSetting::get($key);
                    SiteSetting::set($key, Images::store($request->file($key)), $tab);
                    $this->deleteUpload($old);
                }

                continue;
            }

            if ($field['type'] === 'links') {
                if ($request->has($key)) {
                    $links = collect($request->input($key))->filter(fn ($link) => ! empty($link['url']))
                        ->map(fn ($link) => ['label' => (string) ($link['label'] ?? ''), 'url' => $link['url']])->values();
                    SiteSetting::set($key, $links->toJson(), $tab);
                }

                continue;
            }

            if ($request->has($key)) {
                SiteSetting::set($key, str_replace("\r\n", "\n", (string) $request->input($key)), $tab);
            }
        }

        return redirect()->route('admin.customize', ['tab' => $tab])->with('success', 'Saved. Your changes are live on the website.');
    }

    private function deleteUpload(?string $path): void
    {
        if ($path && str_starts_with($path, 'storage/uploads/')) {
            Storage::disk('public')->delete(substr($path, strlen('storage/')));
        }
    }
}
