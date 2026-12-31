<?php

use App\Models\Appointment;
use App\Models\BookingService;
use App\Models\Page;
use App\Models\User;
use App\Support\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-01 12:00', 'UTC'));
    $this->owner = User::factory()->create(['email' => 'owner@example.com']);
    $this->service = BookingService::create(['name' => 'Session', 'minutes' => 50, 'price_cents' => 15000]);
    $this->nine = CarbonImmutable::parse('2027-01-04 09:00', Booking::timezone());
});

test('blocking time over a booking warns the owner and cancels nobody', function () {
    $a = Booking::book($this->service, $this->nine, ['name' => 'N', 'email' => 'c@example.com', 'phone' => null], byOwner: true);

    $this->actingAs($this->owner)->put(route('admin.booking.update'), ['booking_timezone' => 'America/Vancouver', 'booking_buffer' => 15, 'booking_notice' => 24, 'booking_max_days' => 60, 'booking_step' => 30, 'booking_cancel_hours' => 24, 'booking_reminder_hours' => 24, 'square_env' => 'sandbox', 'block_from' => '2027-01-04T00:00', 'block_to' => '2027-01-05T00:00'])
        ->assertSessionHasErrors('block_from');
    expect($a->fresh()->status)->toBe('booked');
});

test('the dashboard shows what is coming up and what is not working', function () {
    Booking::book($this->service, $this->nine, ['name' => 'Dana Client', 'email' => 'c@example.com', 'phone' => null], byOwner: true);

    $this->actingAs($this->owner)->get('/admin')->assertOk()->assertSee('Dana Client')->assertSee('Automatic tasks are not running')->assertSee('awaiting payment');
    Booking::housekeeping();
    $this->get('/admin')->assertSee('Automatic tasks are running.');
});

test('appointments are found by reference or email', function () {
    $a = Booking::book($this->service, $this->nine, ['name' => 'Dana Client', 'email' => 'Dana@Example.com', 'phone' => null], byOwner: true);
    $this->actingAs($this->owner);

    $this->get(route('admin.appointments', ['q' => 'dana@example.com']))->assertSee('Dana Client');
    $this->get(route('admin.appointments', ['q' => strtolower($a->reference)]))->assertSee('Dana Client');
    $this->get(route('admin.appointments', ['q' => 'nobody@example.com']))->assertDontSee('Dana Client');
    $this->get(route('admin.appointments', ['show' => 'unpaid']))->assertSee('Dana Client');
});

test('a refund recorded by mistake can be undone', function () {
    $a = Booking::book($this->service, $this->nine, ['name' => 'N', 'email' => null, 'phone' => null], byOwner: true);
    $this->actingAs($this->owner);

    foreach ([['action' => 'paid', 'method' => 'cash', 'amount' => 150], ['action' => 'refunded'], ['action' => 'unrefund']] as $step) {
        $this->put(route('admin.appointments.update', $a), $step)->assertSessionHasNoErrors();
    }
    expect($a->fresh()->payment_status)->toBe('paid')->and(Appointment::find($a->id)->paid_cents)->toBe(15000);
});

test('an old page address forwards to the new one', function () {
    $page = Page::create(['type' => 'resource', 'topic' => 'general', 'title' => 'T', 'slug' => 'old-name', 'is_published' => true, 'published_at' => now()]);

    $this->actingAs($this->owner)->put(route('admin.pages.update', $page), ['type' => 'resource', 'topic' => 'general', 'title' => 'T', 'slug' => 'new-name', 'is_published' => '1'])->assertSessionHasNoErrors();

    $this->get('/resources/old-name')->assertRedirect('/resources/new-name')->assertStatus(301);
    $this->get('/resources/never-existed')->assertNotFound();
});

test('a forgotten password is reset by emailed link without revealing who has an account', function () {
    Notification::fake();

    $known = $this->post(route('password.email'), ['email' => 'owner@example.com'])->getSession()->get('status');
    $unknown = $this->post(route('password.email'), ['email' => 'who@example.com'])->getSession()->get('status');
    expect($known)->toBe($unknown);

    Notification::assertSentTo($this->owner, ResetPassword::class, function (ResetPassword $n) {
        $this->post(route('password.update'), ['token' => $n->token, 'email' => 'owner@example.com', 'password' => 'a-new-password-1', 'password_confirmation' => 'a-new-password-1'])
            ->assertRedirect(route('admin.login'));

        return true;
    });
    $this->assertGuest();
    expect(auth()->validate(['email' => 'owner@example.com', 'password' => 'a-new-password-1']))->toBeTrue();
});

test('a refused menu save keeps what was typed', function () {
    $this->actingAs($this->owner)->from(route('admin.menus'))->followingRedirects()
        ->post(route('admin.menus.save'), ['items' => ['new_1' => ['label' => 'Typed link', 'url' => 'javascript:alert(1)', 'location' => 'header']]])
        ->assertSee('Typed link');
});
