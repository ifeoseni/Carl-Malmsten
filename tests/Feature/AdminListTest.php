<?php

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists writing ten to a page, with search and filters and full web addresses', function () {
    foreach (range(1, 13) as $n) {
        Page::create(['type' => 'resource', 'topic' => 'general', 'slug' => "article-$n", 'title' => "Article number $n", 'is_published' => $n === 1]);
    }
    $admin = User::factory()->create();

    $this->actingAs($admin)->get('/admin/pages')->assertOk()->assertSee('Showing 1 to 10 of 13')->assertSee(url('resources/article-13'));
    $this->actingAs($admin)->get('/admin/pages?page=2')->assertSee('Showing 11 to 13 of 13');
    $this->actingAs($admin)->get('/admin/pages?q=number+12')->assertSee('Article number 12')->assertDontSee('Article number 11');
    $this->actingAs($admin)->get('/admin/pages?status=published')->assertSee('Showing 1 to 1 of 1');
});

it('shows every standard page on the dashboard with its web address', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertOk()
        ->assertSee('My website pages')->assertSee(route('individual'))->assertSee(route('terms'))->assertSee('Edit words');
});
