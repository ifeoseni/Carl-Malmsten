<?php

use App\Models\Appointment;
use App\Models\AvailabilityHour;
use App\Models\BookingService;
use App\Models\OutsideBooking;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Booking;
use App\Support\OutsideBookings;
use App\Support\Secrets;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function reviewOwner(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => 'owner'])->save();

    return $user;
}

it('shows the saved booking links in the Booking tab, not the site booking page', function () {
    SiteSetting::set('booking_links', json_encode([['label' => 'Video', 'url' => 'https://calendar.app.google/abc123']]), 'booking');

    $this->actingAs(reviewOwner())->get('/admin/customize?tab=booking')
        ->assertOk()
        ->assertSee('https://calendar.app.google/abc123')
        ->assertDontSee('value="'.route('book').'"', false);
});

it('renders a published page that has no summary and no search description', function () {
    Page::create(['type' => 'resource', 'topic' => 'general', 'slug' => 'bare', 'title' => 'A bare article', 'body' => 'Body words here.', 'is_published' => true]);

    $level = ob_get_level();
    $html = $this->get('/resources/bare')->assertOk()->getContent();

    expect(ob_get_level())->toBe($level)
        ->and($html)->toStartWith('<!DOCTYPE html>')
        ->and($html)->toContain('A bare article')
        ->and($html)->toContain('Body words here.');
});

it('keeps the first Square copy silent even after the quick check made while booking', function () {
    Mail::fake();
    Http::preventStrayRequests();
    Secrets::set('square_token', 'token');
    SiteSetting::set('square_location', 'L1');
    $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', '-07:00'));
    $booking = fn (string $id, string $at) => ['id' => $id, 'status' => 'ACCEPTED', 'start_at' => $at, 'appointment_segments' => [['duration_minutes' => 60]]];
    $all = [$booking('near', '2027-01-05T17:00:00Z'), $booking('far', '2027-01-20T17:00:00Z')];
    Http::fake(fn ($request) => Http::response(['bookings' => array_values(array_filter($all, fn ($b) => CarbonImmutable::parse($b['start_at'])->betweenIncluded(
        CarbonImmutable::parse($request['start_at_min']), CarbonImmutable::parse($request['start_at_max']))))]));

    OutsideBookings::checkSquare(CarbonImmutable::parse('2027-01-05 09:00', '-07:00'));
    OutsideBookings::sync();

    expect(OutsideBooking::count())->toBe(2);
    Mail::assertNothingSent();
});

it('shows a message, not an error page, when a move cannot check the calendar', function () {
    Mail::fake();
    Http::preventStrayRequests();
    $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', '-07:00'));
    $service = BookingService::create(['name' => 'Individual', 'minutes' => 50]);
    AvailabilityHour::create(['weekday' => 2, 'opens' => '09:00', 'closes' => '12:00']);
    $a = Booking::book($service, CarbonImmutable::parse('2027-01-12 09:00', '-07:00'), ['name' => 'Test', 'email' => 't@example.com']);

    SiteSetting::set('google_calendar_id', 'me@example.com');
    Secrets::set('google_key', json_encode(['client_email' => 'svc@example.com']));
    Cache::put('google-token:'.md5('svc@example.com'), 'token', 600);
    Http::fake(['*' => Http::response([], 500)]);

    $this->post(route('book.reschedule', [$a->reference, $a->token]), ['start' => '2027-01-12T10:00:00-07:00'])
        ->assertRedirect($a->manageUrl())->assertSessionHasErrors('start');
    expect(Appointment::first()->localStart()->format('H:i'))->toBe('09:00');
});

it('dates the sitemap by changes to page wording, not by the scheduled task', function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-01 12:00', 'UTC'));
    SiteSetting::set('hero_text', 'New words');
    $this->travelTo(CarbonImmutable::parse('2027-02-01 12:00', 'UTC'));
    SiteSetting::set('scheduler_seen', now()->toIso8601String(), 'booking');

    $this->get('/sitemap.xml')->assertSee('2027-01-01')->assertDontSee('2027-02-01');
});

it('does not keep a Stripe key in the session when the form is sent back', function () {
    config()->set('payments.stripe', true);

    $this->actingAs(reviewOwner())->put('/admin/payments', ['secret' => 'sk_test_abc123', 'billing' => 'once', 'current_password' => 'wrong'])
        ->assertSessionHasErrors('current_password');

    expect(session()->getOldInput())->toHaveKey('billing')->not->toHaveKey('secret');
});
