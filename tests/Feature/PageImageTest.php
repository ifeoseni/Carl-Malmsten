<?php

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('lets the admin upload a picture and shows it lazily inside a page', function () {
    Storage::fake('public');
    $admin = User::factory()->create();

    $url = $this->actingAs($admin)
        ->post('/admin/pages/images', ['image' => UploadedFile::fake()->image('lake.jpg', 600, 400)], ['Accept' => 'application/json'])
        ->assertOk()->json('url');

    expect($url)->toStartWith('/storage/uploads/');
    Storage::disk('public')->assertExists(substr($url, strlen('/storage/')));

    $html = (new Page(['body' => "Before\n\n![A lake]($url)\n\nAfter"]))->bodyHtml();
    expect($html)->toContain('loading="lazy"')->toContain('alt="A lake"');
});

it('refuses files that are not pictures, and visitors who are not signed in', function () {
    Storage::fake('public');

    $this->post('/admin/pages/images', [], ['Accept' => 'application/json'])->assertUnauthorized();

    $this->actingAs(User::factory()->create())
        ->post('/admin/pages/images', ['image' => UploadedFile::fake()->create('script.php', 5)], ['Accept' => 'application/json'])
        ->assertUnprocessable();
});
