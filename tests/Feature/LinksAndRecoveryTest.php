<?php

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('keeps safe links in articles and removes script links', function () {
    $html = (new Page(['body' => 'Read [the fees](/fees-booking), [a study](https://example.org/a), www.example.org or [this](javascript:alert(1)).']))->bodyHtml();

    expect($html)->toContain('<a href="/fees-booking">the fees</a>', '<a href="https://example.org/a">a study</a>', 'href="http://www.example.org"')
        ->not->toContain('javascript:');
});

it('still plays a video that follows a paragraph starting with a link', function () {
    $html = (new Page(['body' => "[Fees](/fees-booking) and more.\n\n[Talk](https://youtu.be/abcdefghijk)"]))->bodyHtml();

    expect($html)->toContain('data-youtube="abcdefghijk"', '<a href="/fees-booking">Fees</a> and more.');
});

it('restores an administrator who lost their password or phone', function () {
    $user = User::factory()->create(['email' => 'owner@example.test']);
    $user->forceFill(['two_factor_secret' => 'ABC', 'two_factor_confirmed_at' => now()])->save();

    expect(Artisan::call('site:admin-reset', ['email' => 'owner@example.test']))->toBe(0);
    preg_match('/Temporary password: (\S+)/', Artisan::output(), $m);
    $user->refresh();

    expect(Hash::check($m[1], $user->password))->toBeTrue()->and($user->two_factor_confirmed_at)->toBeNull();
    expect(Artisan::call('site:admin-reset', ['email' => 'nobody@example.test']))->toBe(1);
});
