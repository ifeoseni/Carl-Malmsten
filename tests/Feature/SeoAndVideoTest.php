<?php

use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function article(string $body): Page
{
    $page = Page::create(['type' => 'resource', 'topic' => 'menswork', 'slug' => 'a-video', 'title' => 'A video', 'summary' => 'About a video.', 'body' => $body, 'is_published' => true]);
    $page->forceFill(['published_at' => now()])->save();

    return $page;
}

it('shows a YouTube link as a player that loads nothing until play is pressed', function () {
    article("Watch this.\n\nhttps://www.youtube.com/watch?v=dQw4w9WgXcQ&t=5\n\n[Short one](https://youtu.be/abcdefghijk)\n\nSee [the channel](https://www.youtube.com/watch?v=dQw4w9WgXcQ) too.");

    $this->get('/resources/a-video')->assertOk()
        ->assertSee('data-youtube="dQw4w9WgXcQ"', false)->assertSee('data-youtube="abcdefghijk"', false)
        ->assertSee('>the channel</a>', false)->assertDontSee('<iframe', false);
    $this->get('/privacy')->assertSee('YouTube');
});

it('lets the admin upload a short video and plays it in the page', function () {
    Storage::fake('public');

    $url = $this->actingAs(User::factory()->create())
        ->post('/admin/pages/videos', ['video' => UploadedFile::fake()->create('talk.mp4', 200, 'video/mp4')], ['Accept' => 'application/json'])
        ->assertOk()->json('url');

    expect((new Page(['body' => "[My talk]($url)"]))->bodyHtml())->toContain('<video controls')->toContain('aria-label="My talk"');

    $this->post('/admin/pages/videos', ['video' => UploadedFile::fake()->create('x.php', 5, 'text/x-php')], ['Accept' => 'application/json'])
        ->assertUnprocessable();
});

it('gives shared links a title, description and picture, and offers share links', function () {
    article('Text.');

    $this->get('/resources/a-video')
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('<meta property="og:description" content="About a video.">', false)
        ->assertSee('mens-counselling-kelowna-mountain-trail-share.jpg', false)
        ->assertSee('twitter:card', false)->assertSee('facebook.com/sharer', false)->assertSee('Copy link');
    $this->get('/privacy')->assertDontSee('Share this page');
});

it('publishes structured data once switched on', function () {
    SiteSetting::set('structured_data', '1', 'seo');
    article('Text.');

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $this->get('/resources/a-video')->getContent(), $m);
    $types = array_column(json_decode($m[1], true)['@graph'], '@type');

    expect($types)->toContain('ProfessionalService', 'Person', 'WebSite', 'WebPage', 'BreadcrumbList', 'Article');
});

it('serves a sitemap and the guides for AI assistants', function () {
    article('The full article text.');

    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect(simplexml_load_string($xml))->not->toBeFalse()->and($xml)->toContain('/resources/a-video', '<lastmod>', '<image:loc>');

    $this->get('/llms.txt')->assertOk()->assertSee('# Carl Malmsten', false)->assertSee('/resources/a-video', false)->assertDontSee('The full article text.');
    $this->get('/llms-full.txt')->assertOk()->assertSee('The full article text.');
    $this->get('/ai.txt')->assertOk()->assertSee('llms.txt');
});

it('welcomes search and AI crawlers only in production', function () {
    config(['app.url' => 'https://localhost']);
    $this->app['env'] = 'production';

    $this->get('https://localhost/robots.txt')->assertOk()->assertSee('User-agent: GPTBot')->assertSee('Disallow: /admin')->assertSee('Sitemap:');
});
