<?php

use App\Support\Imagery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(fn () => config(['imagery.dir' => 'images/test-scenes', 'services.gemini.key' => 'test-key']));
afterEach(fn () => File::deleteDirectory(public_path('images/test-scenes')));

function samplePicture(): string
{
    ob_start();
    imagejpeg(imagecreatetruecolor(2048, 1152));

    return ob_get_clean();
}

it('shows no photograph until one has been made', function () {
    $this->get('/individual-counselling')->assertOk()->assertDontSee('<picture', false);
});

it('asks Gemini for a picture, saves every screen size and lazy loads it', function () {
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['steps' => [['type' => 'model_output', 'content' => [['type' => 'image', 'data' => base64_encode(samplePicture())]]]]])]);

    $this->artisan('site:images', ['slots' => ['individual']])->assertSuccessful();

    expect(Imagery::exists('individual'))->toBeTrue()
        ->and(getimagesize(public_path(Imagery::path('individual', '480')))[1])->toBe(360)
        ->and(getimagesize(public_path(Imagery::path('individual', '1920')))[1])->toBe(1080);
    Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'test-key') && str_contains($request['input'], 'Kelowna, British Columbia'));
    // Visible on arrival on a service page, so it is not lazy there; further down the home page it is.
    $this->get('/individual-counselling')->assertSee('fetchpriority="high"', false)->assertDontSee('loading="lazy"', false)->assertSee('individual-counselling-kelowna-lakeshore-path-1200.webp', false);
    $this->get('/')->assertSee('loading="lazy"', false);
});

it('lazy loads the About and Fees pictures', function () {
    foreach (['about' => '/about', 'fees' => '/fees-booking'] as $slot => $path) {
        $this->get($path)->assertDontSee('<picture', false);
        Imagery::save($slot, samplePicture());
        $this->get($path)->assertSee('loading="lazy"', false)->assertSee(config("imagery.slots.$slot.file").'-480.webp', false);
    }
});

it('reports a refusal from Gemini and writes nothing', function () {
    Http::fake(['*' => Http::response(['error' => ['message' => 'API key not valid']], 400)]);

    $this->artisan('site:images', ['slots' => ['men']])->assertFailed();

    expect(Imagery::exists('men'))->toBeFalse();
});
