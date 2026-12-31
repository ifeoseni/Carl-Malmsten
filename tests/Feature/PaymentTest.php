<?php

use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Content;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function paymentForm(array $overrides = []): array
{
    return array_merge(['current_password' => 'password', 'secret' => 'sk_test_abc123', 'enabled' => '1', 'billing' => 'once', 'amount' => '150', 'item' => 'Appointment'], $overrides);
}

beforeEach(fn () => config()->set('payments.stripe', true));

it('has no payment screen or button unless Stripe is switched on for the installation', function () {
    config()->set('payments.stripe', false);
    $admin = User::factory()->create(['password' => 'password']);

    $this->actingAs($admin)->get('/admin/payments')->assertNotFound();
    $this->actingAs($admin)->put('/admin/payments', paymentForm())->assertNotFound();
    SiteSetting::set('stripe_enabled', '1', 'payments');
    $this->get('/fees-booking')->assertDontSee('Pay with Stripe');
});

it('is off by default', function () {
    $this->get('/fees-booking')->assertOk()->assertDontSee('Pay with Stripe');
    $this->post('/pay')->assertNotFound();
});

it('lets the admin save an encrypted key, switch Stripe on and off, and keeps the key private', function () {
    $admin = User::factory()->create(['password' => 'password']);

    $this->actingAs($admin)->put('/admin/payments', paymentForm())->assertSessionHasNoErrors();

    $stored = SiteSetting::get('stripe_secret');
    expect($stored)->not->toContain('sk_test')->and(Crypt::decryptString($stored))->toBe('sk_test_abc123')
        ->and(Content::toJson())->not->toContain('stripe_secret');
    $this->actingAs($admin)->get('/admin/payments')->assertOk()->assertDontSee('sk_test_abc123');
    $this->get('/fees-booking')->assertSee('Pay with Stripe')->assertSee('$150.00 CAD');
    $this->get('/privacy')->assertSee('Online payment');

    // Restoring a backup leaves the key in place.
    Content::restore(Content::toJson());
    expect(SiteSetting::query()->where('key', 'stripe_secret')->exists())->toBeTrue();

    $this->actingAs($admin)->put('/admin/payments', paymentForm(['secret' => '', 'enabled' => null]))->assertSessionHasNoErrors();
    $this->get('/fees-booking')->assertDontSee('Pay with Stripe');

    $this->actingAs($admin)->put('/admin/payments', paymentForm(['secret' => '', 'enabled' => null, 'remove_secret' => '1']))->assertSessionHasNoErrors();
    expect(SiteSetting::get('stripe_secret'))->toBeNull();
});

it('sends the visitor to a Stripe checkout page, once or monthly', function () {
    Http::fake(['api.stripe.com/*' => Http::response(['url' => 'https://checkout.stripe.com/c/pay/cs_test_1'])]);
    $admin = User::factory()->create(['password' => 'password']);
    SiteSetting::set('contact_email', 'hello@example.test');

    $this->actingAs($admin)->put('/admin/payments', paymentForm(['billing' => 'monthly']));
    $this->post('/pay')->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

    Http::assertSent(fn ($request) => $request['mode'] === 'subscription'
        && $request['line_items'][0]['price_data']['unit_amount'] == 15000
        && $request['line_items'][0]['price_data']['recurring']['interval'] === 'month'
        && $request->hasHeader('Authorization', 'Bearer sk_test_abc123'));
});

it('refuses bad settings and copes with a Stripe error', function () {
    Http::fake(['api.stripe.com/*' => Http::response(['error' => ['type' => 'invalid_request_error']], 401)]);
    $admin = User::factory()->create(['password' => 'password']);
    SiteSetting::set('contact_email', ''); // no way to ask to cancel

    $this->actingAs($admin)->put('/admin/payments', paymentForm(['secret' => 'pk_live_abc']))->assertSessionHasErrors('secret');
    $this->actingAs($admin)->put('/admin/payments', paymentForm(['current_password' => 'wrong']))->assertSessionHasErrors('current_password');
    $this->actingAs($admin)->put('/admin/payments', paymentForm(['billing' => 'monthly']))->assertSessionHasErrors('billing');

    $this->actingAs($admin)->put('/admin/payments', paymentForm());
    $this->post('/pay')->assertRedirect(route('fees').'?payment=unavailable#book');
});
