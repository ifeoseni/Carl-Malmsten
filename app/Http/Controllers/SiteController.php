<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\ServiceCard;
use App\Models\SiteSetting;
use App\Support\Imagery;
use App\Support\Seo;
use App\Support\Stripe;

class SiteController extends Controller
{
    public function home()
    {
        return view('site.home', [
            'services' => ServiceCard::where('is_active', true)->orderBy('order')->orderBy('id')->get(),
        ]);
    }

    public function service(string $service)
    {
        $topic = $service === 'men' ? 'menswork' : $service;

        return view('site.service', [
            'p' => $service,
            'related' => Page::resources()->where('topic', $topic)->limit(3)->get(),
        ]);
    }

    public function about()
    {
        return view('site.about');
    }

    public function fees()
    {
        return view('site.fees');
    }

    public function pay()
    {
        abort_unless(Stripe::enabled(), 404);
        $url = Stripe::checkoutUrl();

        return $url ? redirect()->away($url, 303) : redirect()->to(route('fees').'?payment=unavailable#book', 303);
    }

    public function privacy()
    {
        return view('site.privacy');
    }

    public function terms()
    {
        return view('site.terms');
    }

    public function landing(string $slug)
    {
        $page = Page::published()->where('type', 'landing')->where('slug', $slug)->first();

        if (! $page) {
            return $this->moved('landing', $slug);
        }

        // One address per page: a topic change moves it, and the old address follows.
        return url()->current() === $page->url() ? $this->show($page) : redirect($page->url(), 301);
    }

    public function resources()
    {
        $resources = Page::resources()->get();
        abort_if($resources->isEmpty(), 404);

        return view('site.resources', compact('resources'));
    }

    public function resource(string $slug)
    {
        $page = Page::resources()->where('slug', $slug)->first();

        return $page ? $this->show($page) : $this->moved('resource', $slug);
    }

    /** Sends an old address on to where that page lives now. */
    private function moved(string $type, string $slug)
    {
        $id = (json_decode((string) SiteSetting::get('moved_pages'), true) ?: [])["$type/$slug"] ?? null;
        $page = $id ? Page::published()->find($id) : null;
        abort_unless($page, 404);

        return redirect($page->url(), 301);
    }

    public static function show(Page $page, bool $preview = false)
    {
        $related = Page::resources()->where('topic', $page->topic)->whereKeyNot($page->getKey())->limit(3)->get();

        return view('site.page', compact('page', 'related', 'preview'));
    }

    public function sitemap()
    {
        // Page wording only: the scheduled tasks rewrite their own rows every few minutes.
        $wording = collect(config('cms.tabs'))->flatMap(fn ($tab) => array_keys($tab['fields']))->all();
        $edited = SiteSetting::whereIn('key', $wording)->max('updated_at');
        $static = collect(['home' => 'approach', 'individual' => 'individual', 'couples' => 'couples', 'men' => 'men', 'about' => 'about', 'fees' => 'fees', 'privacy' => null, 'terms' => null])
            ->map(fn ($slot, $name) => ['loc' => route($name), 'lastmod' => $edited, 'image' => $slot && Imagery::exists($slot) ? asset(Imagery::path($slot, '1920')) : null])
            ->values();
        $pages = Page::published()->where('noindex', false)->get();

        if ($pages->contains('type', 'resource')) {
            $static->push(['loc' => route('resources'), 'lastmod' => $pages->where('type', 'resource')->max('updated_at'), 'image' => null]);
        }

        $urls = $static->concat($pages->map(fn ($page) => ['loc' => $page->url(), 'lastmod' => $page->updated_at, 'image' => $page->cover ? asset($page->cover) : null]));

        return response(view('site.sitemap', compact('urls'))->render(), 200, ['Content-Type' => 'application/xml']);
    }

    /** Crawlers named so that it is plain AI search and assistants are welcome. */
    private const CRAWLERS = ['*', 'Googlebot', 'Bingbot', 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot', 'Applebot-Extended', 'CCBot'];

    /** Search engines are only invited in production. */
    public function robots()
    {
        $body = "User-agent: *\nDisallow: /\n";

        if (app()->isProduction()) {
            $body = implode('', array_map(fn ($agent) => "User-agent: $agent\n", self::CRAWLERS))
                ."Allow: /\nDisallow: /admin\nDisallow: /pay\n\nSitemap: ".route('sitemap')."\n";
        }

        return $this->text($body);
    }

    public function llms()
    {
        return $this->text(Seo::llms());
    }

    public function llmsFull()
    {
        return $this->text(Seo::llms(full: true));
    }

    public function ai()
    {
        return $this->text("# How AI services may use this website\n\nSearch, answers and citations: allowed. Please link to the page you quote.\n"
            ."The content is general information, not counselling advice.\n\nGuide: ".url('llms.txt')."\nFull text: ".url('llms-full.txt')."\nSitemap: ".route('sitemap')."\n");
    }

    private function text(string $body)
    {
        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
