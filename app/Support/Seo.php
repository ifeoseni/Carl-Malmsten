<?php

namespace App\Support;

use App\Models\Page;
use App\Models\ServiceCard;
use App\Models\SiteSetting as S;

/** What search engines, social networks and AI assistants are told about each page. */
class Seo
{
    /** Routes whose picture is one of the scenery slots. */
    private const SLOTS = ['home' => 'approach', 'individual' => 'individual', 'couples' => 'couples', 'men' => 'men', 'about' => 'about', 'fees' => 'fees'];

    private const TOPIC_SLOTS = ['menswork' => 'men', 'individual' => 'individual', 'couples' => 'couples', 'general' => 'approach'];

    /**
     * The picture shown when a link is shared: the page's own first picture, else its scene.
     *
     * @return array{url: string, width: ?int, height: ?int, alt: string}
     */
    public static function shareImage(?Page $page = null): array
    {
        if ($page?->cover) {
            return ['url' => asset($page->cover), 'width' => null, 'height' => null, 'alt' => (string) $page->cover_alt];
        }

        if ($page && preg_match('#!\[([^\]]*)\]\((/storage/uploads/[\w.-]+\.(?:jpe?g|png|webp))\)#i', (string) $page->body, $m)) {
            return ['url' => url($m[2]), 'width' => null, 'height' => null, 'alt' => $m[1]];
        }

        $slot = $page ? (self::TOPIC_SLOTS[$page->topic] ?? 'approach') : (self::SLOTS[request()->route()?->getName()] ?? 'approach');

        if (is_file(public_path($path = Imagery::sharePath($slot)))) {
            return ['url' => asset($path), 'width' => 1200, 'height' => 630, 'alt' => (string) config("imagery.slots.$slot.alt")];
        }

        return ['url' => asset('apple-touch-icon.png'), 'width' => null, 'height' => null, 'alt' => (string) S::get('brand_name')];
    }

    /** Built only from facts the owner has filled in, and only published once switched on. */
    public static function structuredData(string $title, string $description, ?Page $page = null): string
    {
        $home = url('/');
        $here = url()->current();
        $route = request()->route()?->getName();
        $name = S::get('brand_name').', '.S::get('brand_credentials');
        $image = self::shareImage($page)['url'];
        $services = ServiceCard::where('is_active', true)->orderBy('order')->get();

        $graph = [
            ['@type' => 'Person', '@id' => "$home#carl", 'name' => S::get('brand_name'), 'jobTitle' => 'Registered Clinical Counsellor', 'url' => route('about'), 'worksFor' => ['@id' => "$home#practice"]],
            array_filter([
                '@type' => 'ProfessionalService',
                '@id' => "$home#practice",
                'name' => $name,
                'description' => S::get('meta_description'),
                'url' => $home,
                'image' => $image,
                'areaServed' => ['@type' => 'City', 'name' => 'Kelowna, British Columbia'],
                'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => S::get('contact_address'), 'addressLocality' => 'Kelowna', 'addressRegion' => 'BC', 'addressCountry' => 'CA']),
                'email' => S::get('contact_email'),
                'telephone' => S::get('contact_phone'),
                'founder' => ['@id' => "$home#carl"],
                'hasOfferCatalog' => $services->isEmpty() ? null : ['@type' => 'OfferCatalog', 'name' => 'Counselling services', 'itemListElement' => $services->map(fn ($card) => [
                    '@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $card->title, 'description' => $card->description, 'url' => url($card->url)],
                ])->all()],
            ]),
            ['@type' => 'WebSite', '@id' => "$home#website", 'url' => $home, 'name' => $name, 'inLanguage' => 'en-CA', 'publisher' => ['@id' => "$home#practice"]],
            ['@type' => 'WebPage', '@id' => "$here#page", 'url' => $here, 'name' => $title, 'description' => $description, 'inLanguage' => 'en-CA', 'isPartOf' => ['@id' => "$home#website"], 'primaryImageOfPage' => $image],
        ];

        if ($route !== 'home') {
            $trail = [['Home', $home]];
            if ($page?->type === 'resource') {
                $trail[] = ['Resources', route('resources')];
            }
            $trail[] = [$page?->title ?? trim(explode('|', $title)[0]), $here];
            $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn ($crumb, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb[0], 'item' => $crumb[1]], $trail, array_keys($trail))];
        }

        if ($page?->type === 'resource') {
            $graph[] = array_filter([
                '@type' => 'Article', 'headline' => $page->title, 'description' => $description, 'image' => $image,
                'datePublished' => $page->published_at?->toIso8601String(), 'dateModified' => $page->updated_at?->toIso8601String(),
                'author' => ['@id' => "$home#carl"], 'publisher' => ['@id' => "$home#practice"], 'mainEntityOfPage' => ['@id' => "$here#page"],
            ]);
        }

        return json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES);
    }

    /** A plain-text guide for AI assistants (llmstxt.org); the full version carries the page text. */
    public static function llms(bool $full = false): string
    {
        $brand = S::get('brand_name').', '.S::get('brand_credentials');
        $out = ["# $brand", '', '> '.S::get('meta_description'), '',
            'Registered Clinical Counsellor in Kelowna, British Columbia, Canada. In-person appointments in Kelowna and online where appropriate.',
            'This is not an emergency service. In an emergency in Canada call 911; for suicide crisis support call or text 988.', ''];

        $core = [
            'Home' => [route('home'), 'meta_description', ['hero_title', 'hero_text', 'about_text', 'home_functional_text', 'home_integrative_text', 'home_collaborative_text']],
            'Individual counselling' => [route('individual'), 'individual_meta_description', ['individual_lead', 'individual_intro', 'individual_areas', 'individual_how']],
            'Couples counselling' => [route('couples'), 'couples_meta_description', ['couples_lead', 'couples_intro', 'couples_areas', 'couples_how']],
            "Men's counselling" => [route('men'), 'men_meta_description', ['men_lead', 'men_intro', 'men_areas', 'men_how']],
            'About' => [route('about'), 'about_page_meta_description', ['about_page_intro', 'about_page_approach', 'about_page_process']],
            'Fees and booking' => [route('fees'), 'fees_meta_description', ['fees_intro', 'fees_payment', 'fees_cancel']],
        ];
        $published = Page::published()->where('noindex', false)->orderByDesc('published_at')->get();

        if ($full) {
            foreach ($core as $title => [$url, , $keys]) {
                array_push($out, "## $title", '', "URL: $url", '');
                foreach ($keys as $key) {
                    if ($text = trim((string) S::get($key))) {
                        array_push($out, $text, '');
                    }
                }
            }
            foreach ($published as $page) {
                array_push($out, "## {$page->title}", '', 'URL: '.$page->url(), '', trim((string) $page->summary), '', trim((string) $page->body), '');
            }
        } else {
            $out[] = '## Pages';
            $out[] = '';
            foreach ($core as $title => [$url, $description]) {
                $out[] = "- [$title]($url): ".S::get($description);
            }
            foreach (['resource' => 'Educational resources', 'landing' => 'Programs'] as $type => $heading) {
                if (($items = $published->where('type', $type))->isNotEmpty()) {
                    array_push($out, '', "## $heading", '');
                    foreach ($items as $page) {
                        $out[] = "- [{$page->title}]({$page->url()}): {$page->summary}";
                    }
                }
            }
            array_push($out, '', '## Optional', '', '- [Full text of this site]('.url('llms-full.txt').')');
        }

        return implode("\n", $out)."\n";
    }
}
