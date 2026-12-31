<?php

use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

$pages = ['/', '/individual-counselling', '/couples-counselling', '/mens-counselling', '/about', '/fees-booking'];

it('serves each launch page with one h1, a booking link, no cookies and no broken links', function (string $path) {
    $response = $this->get($path)->assertOk()->assertSee('Book a Session');
    $html = $response->getContent();

    $header = Str::between($html, '<header class="site-header">', '</header>');

    expect($header)->toContain('id="site-nav"')->toContain('nav-toggle')->toContain('The Work')->toContain('Fees &amp; Booking')->toContain('header-book');
    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->not->toContain('href="#"')->not->toContain('29 years')->not->toContain('RHyp')
        ->and($response->headers->getCookies())->toBeEmpty();
})->with([...$pages, '/privacy', '/terms']);

it('gives every launch page a unique title and description', function () use ($pages) {
    $meta = collect($pages)->map(function ($path) {
        preg_match('#<title>(.*?)</title>.*?name="description" content="(.*?)"#s', $this->get($path)->getContent(), $m);

        return [$m[1], $m[2]];
    });

    expect($meta->pluck(0)->unique())->toHaveCount(6)->and($meta->pluck(1)->unique())->toHaveCount(6);
});

it('updates the old placeholder menu and cards to the specification', function () {
    $this->get('/')
        ->assertSee('The Work')->assertSee('Fees &amp; Booking', false)->assertSee('CouplesWork')->assertSee('MensWork')
        ->assertSee('/mens-counselling', false);
});

it('sends every booking button to the booking page, which links to the provider', function () {
    $this->get('/about')->assertSee('/fees-booking#book', false);

    SiteSetting::set('booking_url', 'https://book.example.test/carl');

    foreach (['/', '/about', '/mens-counselling', '/fees-booking'] as $path) {
        $this->get($path)->assertSee(route('book'), false)->assertDontSee('book.example.test', false);
    }
    $this->get('/book')->assertOk()->assertSee('https://book.example.test/carl', false);
});

it('shows Carl\'s portrait and only mentions a booking link when one exists', function () {
    $this->get('/')->assertSee('images/carl-portrait.jpg', false);
    $this->get('/fees-booking')->assertDontSee('booking link below');

    SiteSetting::set('booking_url', 'https://book.example.test/carl');

    $this->get('/fees-booking')->assertSee('booking link below');
});

it('refuses a booking link that is not https', function () {
    $this->actingAs(User::factory()->create())
        ->post('/admin/customize/booking', ['booking_links' => [['label' => 'Bad', 'url' => 'javascript:alert(1)']]])
        ->assertSessionHasErrors('booking_links.0.url');
});

it('keeps resources hidden until one is published', function () {
    $page = Page::create(['type' => 'resource', 'slug' => 'anger', 'title' => 'Understanding anger']);

    $this->get('/resources')->assertNotFound();
    $this->get('/resources/anger')->assertNotFound();
    $this->get('/')->assertDontSee('>Resources<', false);

    $page->update(['is_published' => true]);

    $this->get('/resources')->assertOk()->assertSee('Understanding anger');
    $this->get('/mens-counselling')->assertSee('Further reading');
    $this->get('/')->assertSee('>Resources<', false);
});

it('publishes MensWork landing pages from the admin and strips unsafe content', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->post('/admin/pages', [
        'type' => 'landing', 'topic' => 'menswork', 'title' => 'Anger and Stress', 'slug' => '',
        'body' => "## A heading\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1))",
    ])->assertSessionHasNoErrors();

    $page = Page::sole();
    expect($page->slug)->toBe('anger-and-stress')->and($page->is_published)->toBeFalse();
    $this->get('/menswork/anger-and-stress')->assertNotFound();
    $this->get("/admin/pages/{$page->id}/preview")->assertOk()->assertSee('visible only to you');

    $this->put("/admin/pages/{$page->id}", [
        'type' => 'landing', 'topic' => 'menswork', 'title' => 'Anger and Stress', 'slug' => 'anger-and-stress',
        'body' => $page->body, 'is_published' => '1',
    ])->assertSessionHasNoErrors();

    $this->get('/menswork/anger-and-stress')->assertOk()->assertSee('A heading')
        ->assertDontSee('alert(1)</script>', false)->assertDontSee('javascript:', false);
    $this->get('/sitemap.xml')->assertOk()->assertSee('/menswork/anger-and-stress');
});

it('protects the page manager from visitors', function () {
    $this->get('/admin/pages')->assertRedirect('/login');
    $this->post('/admin/pages', [])->assertRedirect('/login');
});

it('blocks search engines outside production', function () {
    $this->get('/robots.txt')->assertSee('Disallow: /');
    $this->get('/')->assertSee('noindex', false);
});

it('shows the default contact email until the admin changes or clears it', function () {
    $this->get('/fees-booking')->assertSee('mailto:hello@carlmalmsten.ca', false);

    $this->actingAs(User::factory()->create())
        ->post('/admin/customize/booking', ['contact_email' => ''])
        ->assertSessionHasNoErrors();

    $this->get('/fees-booking')->assertDontSee('hello@carlmalmsten');
});

it('lets the admin keep several booking links and lets visitors choose', function () {
    $this->actingAs(User::factory()->create())
        ->post('/admin/customize/booking', ['booking_links' => [
            ['label' => 'In person', 'url' => 'https://book.example.test/room'],
            ['label' => 'Online', 'url' => 'https://book.example.test/video'],
            ['label' => '', 'url' => ''],
        ]])
        ->assertSessionHasNoErrors();

    $this->get('/about')->assertSee(route('book'), false);
    $this->get('/book')->assertSee('In person')->assertSee('https://book.example.test/room', false)->assertSee('https://book.example.test/video', false);
});
