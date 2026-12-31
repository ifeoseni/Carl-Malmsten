<?php

use App\Models\Appointment;
use App\Models\AppointmentPayment;
use App\Models\AvailabilityHour;
use App\Models\BookingService;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Booking;
use App\Support\Payments;
use App\Support\Secrets;
use App\Support\Square;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-01 12:00', 'UTC'));
    $this->service = BookingService::create(['name' => 'Session', 'minutes' => 50, 'price_cents' => 15000, 'payment_link' => 'https://square.link/u/own']);
    $this->nine = CarbonImmutable::parse('2027-01-04 09:00', Booking::timezone());
});

test('a payment recorded by hand is not counted again against another session', function () {
    $client = ['name' => 'N', 'email' => 'c@example.com', 'phone' => null];
    $first = Booking::book($this->service, $this->nine, $client, byOwner: true);
    $second = Booking::book($this->service, $this->nine->addWeek(), $client, byOwner: true);
    Secrets::set('square_token', 'token');
    SiteSetting::set('square_location', 'L1');
    $paid = now()->toIso8601String();
    Payments::record($first, 'square', 15000);
    Http::fake(['*/v2/payments*' => Http::response(['payments' => [['id' => 'z1', 'status' => 'COMPLETED', 'buyer_email_address' => 'c@example.com', 'amount_money' => ['amount' => 15000], 'created_at' => $paid]]])]);

    Square::sync();
    Square::sync();

    expect($second->fresh()->payment_status)->toBe('unpaid')->and($first->fresh()->square_payment_id)->toBe('z1')->and(AppointmentPayment::count())->toBe(1);
});

test('failed tries do not close booking for everyone, and one visitor cannot take many times', function () {
    SiteSetting::set('booking_enabled', '1');
    foreach (range(1, 5) as $d) {
        AvailabilityHour::create(['weekday' => $d, 'opens' => '09:00', 'closes' => '17:00']);
    }
    $send = fn (string $start, int $i) => $this->withoutMiddleware(ThrottleRequests::class)->post(route('book.store'),
        ['service' => $this->service->key(), 'start' => $start, 'name' => 'N', 'email' => "p$i@example.com", 'pay_with' => 'cash', 'consent' => '1']);

    foreach (range(1, 35) as $i) {
        $send('2027-01-02T03:00:00-07:00', $i);
    }
    expect(RateLimiter::attempts('book-all'))->toBe(0);

    foreach (range(0, 7) as $week) {
        $send($this->nine->addWeeks($week)->toIso8601String(), 40 + $week);
    }
    expect(Appointment::count())->toBe(5);
});

test('changing the sign-in email needs the password', function () {
    $user = User::factory()->create(['email' => 'me@example.com']);
    $this->actingAs($user);

    $this->put(route('admin.profile.update'), ['name' => 'Me', 'email' => 'thief@example.com'])->assertSessionHasErrors('current_password');
    $this->put(route('admin.profile.update'), ['name' => 'New name', 'email' => 'me@example.com'])->assertSessionHasNoErrors();
    $this->put(route('admin.profile.update'), ['name' => 'Me', 'email' => 'new@example.com', 'current_password' => 'password'])->assertSessionHasNoErrors();
    expect($user->fresh()->email)->toBe('new@example.com');
});

it('refuses script links in menus and service cards', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->post('/admin/menus', ['items' => ['new_1' => ['location' => 'header', 'label' => 'Bad', 'url' => 'javascript:alert(1)']]])
        ->assertSessionHasErrors('items.new_1.url');
    $this->actingAs($admin)->post('/admin/services', ['items' => ['new_1' => ['title' => 'Bad', 'url' => 'data:text/html,x']]])
        ->assertSessionHasErrors('items.new_1.url');
    $this->actingAs($admin)->post('/admin/menus', ['items' => ['new_1' => ['location' => 'header', 'label' => 'About', 'url' => '/about']]])
        ->assertSessionHasNoErrors();
});

it('limits password guesses for one account from any address', function () {
    foreach (range(1, 10) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$i"])->post('/admin/login', ['email' => 'a@example.com', 'password' => 'no']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->post('/admin/login', ['email' => 'a@example.com', 'password' => 'no'])->assertStatus(429);
});

it('forgets a half-finished sign-in after ten minutes', function () {
    $user = User::factory()->create(['password' => 'password']);
    $user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin/two-factor');
    $this->travel(11)->minutes();

    $this->get('/admin/two-factor')->assertRedirect('/admin/login');
});

it('keeps the person who changes their password signed in', function () {
    $user = User::factory()->create(['password' => 'password']);

    $this->actingAs($user)->put('/admin/profile/password', ['current_password' => 'password', 'password' => 'a-new-password', 'password_confirmation' => 'a-new-password'])
        ->assertSessionHasNoErrors();
    $this->get('/admin/profile')->assertOk();
});
