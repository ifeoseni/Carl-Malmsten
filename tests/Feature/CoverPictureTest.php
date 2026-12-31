<?php

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('saves a main picture and shows it at the top, in lists and when shared', function () {
    Storage::fake('public');
    $form = ['type' => 'resource', 'topic' => 'menswork', 'title' => 'With picture', 'is_published' => '1', 'cover_alt' => 'A calm lake'];
    $this->actingAs(User::factory()->create());

    $this->post('/admin/pages', $form + ['cover_file' => UploadedFile::fake()->image('lake.jpg', 900, 600)])->assertSessionHasNoErrors();
    $page = Page::sole();

    expect($page->cover)->toStartWith('storage/uploads/');
    $this->get('/resources/with-picture')->assertSee($page->cover, false)->assertSee('alt="A calm lake"', false)
        ->assertSee('<meta property="og:image" content="'.asset($page->cover).'">', false);
    $this->get('/resources')->assertSee($page->cover, false);

    $this->put("/admin/pages/{$page->id}", $form + ['remove_cover' => '1'])->assertSessionHasNoErrors();
    expect($page->fresh()->cover)->toBeNull()
        ->and(Storage::disk('public')->allFiles('uploads'))->toBeEmpty();

    $this->put("/admin/pages/{$page->id}", $form + ['cover_file' => UploadedFile::fake()->image('lake.jpg', 900, 600)]);
    $this->delete("/admin/pages/{$page->id}");
    expect(Storage::disk('public')->allFiles('uploads'))->toBeEmpty();
});
