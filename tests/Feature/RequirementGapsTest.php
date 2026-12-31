<?php

use App\Models\AvailabilityHour;
use App\Models\BookingService;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', '-07:00'));
    $this->service = BookingService::create(['name' => 'Individual', 'minutes' => 50, 'price_cents' => 15000]);
    AvailabilityHour::create(['weekday' => 2, 'opens' => '09:00', 'closes' => '12:00']);
    SiteSetting::set('booking_enabled', '1');
    $this->nine = CarbonImmutable::parse('2027-01-05 09:00', '-07:00');
});

test('a reminder that could not be emailed is tried again and the owner is told', function () {
    Mail::fake();
    $a = Booking::book($this->service, $this->nine, ['name' => 'Test', 'email' => 'test@example.com']);

    // Inside the 24 hours before the appointment.
    $this->travel(2)->hours();
    $fake = Mail::getFacadeRoot();
    Mail::shouldReceive('to')->andThrow(new RuntimeException('Mail server down'));
    Booking::housekeeping();
    expect($a->fresh()->reminded_at)->toBeNull();
    $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertSee('An email could not be sent');

    Mail::swap($fake);
    Booking::housekeeping();
    expect($a->fresh()->reminded_at)->not->toBeNull()->and(SiteSetting::get('mail_failed_at'))->toBeNull();
});

test('the cancellation policy is shown before a booking is confirmed', function () {
    $this->get(route('book', ['session' => 'individual']))->assertOk()->assertSeeInOrder(['Cancellation policy', 'Confirm booking']);
});

test('landing pages for other topics are not filed under MensWork', function () {
    $page = Page::create(['type' => 'landing', 'topic' => 'couples', 'slug' => 'repair', 'title' => 'Repair', 'body' => 'Text.', 'is_published' => true]);

    expect($page->url())->toEndWith('/programs/repair');
    $this->get('/programs/repair')->assertOk();
    $this->get('/menswork/repair')->assertRedirect($page->url());
    $this->get('/sitemap.xml')->assertSee('/programs/repair')->assertDontSee('/menswork/repair');
});

test('the Resources search title can be edited', function () {
    Page::create(['type' => 'resource', 'topic' => 'general', 'slug' => 'a', 'title' => 'A', 'body' => 'Text.', 'is_published' => true]);
    SiteSetting::set('resources_meta_title', 'Reading for clients');

    $this->get(route('resources'))->assertSee('<title>Reading for clients</title>', false);
});
