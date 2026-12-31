<?php

namespace App\Models;

use App\Support\Imagery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** A MensWork funnel landing page or an educational resource. Drafts are never public. */
class Page extends Model
{
    public const TYPES = ['landing' => 'Landing page', 'resource' => 'Resource'];

    public const TOPICS = ['menswork' => 'MensWork', 'individual' => 'Individual Work', 'couples' => 'CouplesWork', 'general' => 'General'];

    protected $fillable = ['type', 'topic', 'slug', 'title', 'summary', 'cover', 'cover_alt', 'body', 'cta_label', 'meta_title', 'meta_description', 'noindex', 'is_published'];

    protected $casts = ['is_published' => 'boolean', 'noindex' => 'boolean', 'published_at' => 'datetime'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeResources(Builder $query): Builder
    {
        return $query->where('type', 'resource')->published()->orderByDesc('published_at')->orderByDesc('id');
    }

    /**
     * The main picture: the one the owner chose, else the scenery for the topic.
     *
     * @return array{url: string, srcset: ?string, alt: string}|null
     */
    public function picture(): ?array
    {
        if ($this->cover) {
            return ['url' => asset($this->cover), 'srcset' => null, 'alt' => (string) $this->cover_alt];
        }

        $slot = ['menswork' => 'men', 'individual' => 'individual', 'couples' => 'couples'][$this->topic] ?? 'approach';

        if (! Imagery::exists($slot)) {
            return null;
        }

        return [
            'url' => asset(Imagery::path($slot, '800')),
            'srcset' => collect(['480', '800', '1200'])->map(fn ($width) => asset(Imagery::path($slot, $width))." {$width}w")->implode(', '),
            'alt' => (string) config("imagery.slots.$slot.alt"),
        ];
    }

    public function url(): string
    {
        if ($this->type !== 'landing') {
            return route('resources.show', $this->slug);
        }

        return route($this->topic === 'menswork' ? 'landing' : 'program', $this->slug);
    }

    private const YOUTUBE = '#^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:[^\s"]*&)?v=|shorts/|embed/|live/)|youtu\.be/)([\w-]{11})#';

    /** A link alone on its line becomes a player: a YouTube video, or one uploaded here. */
    private static function video(string $href, string $text): ?string
    {
        $url = html_entity_decode($href);
        $title = trim(html_entity_decode(strip_tags($text), ENT_QUOTES));
        $title = $title === '' || str_contains($title, '://') || str_starts_with($title, 'www.') ? 'Video' : $title;

        if (preg_match('#^/storage/uploads/[\w.-]+\.(mp4|webm)$#', $url)) {
            return '<div class="video"><video controls playsinline preload="metadata" src="'.e($url).'" aria-label="'.e($title).'"></video></div>';
        }

        if (! preg_match(self::YOUTUBE, $url, $id)) {
            return null;
        }

        // Nothing is requested from YouTube until the reader presses play (see site.js).
        return '<div class="video"><a class="video-play" href="https://www.youtube.com/watch?v='.$id[1].'" data-youtube="'.$id[1].'" data-title="'.e($title).'">'
            .'<span class="video-button" aria-hidden="true"></span><span class="video-title">Play: '.e($title).'</span><span class="video-note">The video loads from YouTube when you press play.</span></a></div>';
    }

    public static function anyYouTube(): bool
    {
        return static::published()->where('body', 'like', '%youtu%')->exists();
    }

    /** Markdown with raw HTML and unsafe links removed. */
    public function bodyHtml(): string
    {
        $html = Str::markdown((string) $this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        // The page title is the only top heading.
        $html = str_replace(['<h1>', '</h1>'], ['<h2>', '</h2>'], $html);

        $html = preg_replace_callback('#<p><a href="([^"]+)">((?:(?!</a>|</p>).)*)</a></p>#s', fn (array $m) => self::video($m[1], $m[2]) ?? $m[0], $html);

        // Pictures load as the reader reaches them; their size is reserved so text does not jump.
        return preg_replace_callback('/<img src="([^"]*)"/', function (array $m) {
            $size = preg_match('#^/storage/(uploads/[\w.-]+)$#', $m[1], $f) && is_file($path = Storage::disk('public')->path($f[1])) ? getimagesize($path) : false;

            return '<img loading="lazy" decoding="async"'.($size ? ' '.$size[3] : '').' src="'.$m[1].'"';
        }, $html);
    }
}
