<?php

use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Content;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('matches the RFC 6238 test vectors', function () {
    $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    expect(Totp::code($secret, intdiv(59, 30)))->toBe('287082')
        ->and(Totp::code($secret, intdiv(1111111109, 30)))->toBe('081804')
        ->and(Totp::code($secret, intdiv(2000000000, 30)))->toBe('279037');
});

it('requires a fresh code after the password when two-step sign-in is on', function () {
    $secret = Totp::secret();
    $user = User::factory()->create(['password' => 'correct-horse']);
    $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_recovery' => ['recover-me1']])->save();
    $login = fn () => $this->post('/admin/login', ['email' => $user->email, 'password' => 'correct-horse']);

    $login()->assertRedirect('/admin/two-factor');
    $this->assertGuest();

    $this->post('/admin/two-factor', ['code' => '000000x'])->assertSessionHasErrors('code');
    $this->assertGuest();

    $code = Totp::code($secret, intdiv(time(), 30));
    $this->post('/admin/two-factor', ['code' => $code])->assertRedirect('/admin');
    $this->assertAuthenticatedAs($user);

    // The same code cannot be replayed.
    $this->post('/admin/logout');
    $login();
    $this->post('/admin/two-factor', ['code' => $code])->assertSessionHasErrors('code');

    // A recovery code works once. (Move past the sign-in rate limit first.)
    $this->travel(2)->minutes();
    $this->post('/admin/two-factor', ['code' => 'recover-me1'])->assertRedirect('/admin');
    expect($user->fresh()->two_factor_recovery)->toBe([]);
});

it('can insist on two-step sign-in before the admin is used', function () {
    config(['security.require_mfa' => true]);

    $this->actingAs(User::factory()->create())->get('/admin')->assertRedirect('/admin/profile');
    $this->get('/admin/profile')->assertOk();
});

it('exports content without accounts and restores it', function () {
    SiteSetting::set('brand_name', 'Before');
    $admin = User::factory()->create();
    $json = Content::toJson();

    $this->actingAs($admin)->get('/admin/export')->assertOk();
    expect($json)->not->toContain($admin->email);

    SiteSetting::set('brand_name', 'After');
    Content::restore($json);

    expect(DB::table('site_settings')->where('key', 'brand_name')->value('value'))->toBe('Before');
});
