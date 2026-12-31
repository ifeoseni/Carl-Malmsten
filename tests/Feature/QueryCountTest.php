<?php

use App\Models\Appointment;
use App\Models\AvailabilityHour;
use App\Models\BlockedPeriod;
use App\Models\BookingService;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\ServiceCard;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/** Adds one of everything that a list page shows, three rows at a time. */
function grow(): void
{
    foreach (range(1, 3) as $i) {
        $k = Str::random(8);
        $service = BookingService::create(['name' => "Session $k", 'minutes' => 50, 'price_cents' => 15000, 'links' => [['tier' => 'VIP', 'days' => [1], 'price_cents' => 20000, 'url' => null]]]);
        $start = CarbonImmutable::parse('2027-02-01 17:00', 'UTC')->addDays(Appointment::count());
        Booking::book($service, $start->setTimezone(Booking::timezone()), ['name' => "Client $k", 'email' => "$k@example.com", 'phone' => null], byOwner: true);
        Page::create(['type' => 'resource', 'topic' => 'general', 'title' => "Page $k", 'slug' => strtolower($k), 'is_published' => true, 'published_at' => now()]);
        MenuItem::create(['location' => 'header', 'label' => $k, 'url' => '/about', 'is_active' => true, 'order' => 20]);
        ServiceCard::create(['title' => $k, 'description' => 'd', 'url' => '/about', 'is_active' => true, 'order' => 20]);
        BlockedPeriod::create(['starts_at' => $start->addMonths(2), 'ends_at' => $start->addMonths(2)->addHour(), 'note' => $k]);
    }
}

test('no page runs more database queries as the lists grow', function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-01 12:00', 'UTC'));
    SiteSetting::set('booking_enabled', '1');
    foreach (range(1, 5) as $d) {
        AvailabilityHour::create(['weekday' => $d, 'opens' => '09:00', 'closes' => '16:00']);
    }
    $this->actingAs(User::factory()->create());

    $pages = ['/', '/about', '/book', '/resources', '/sitemap.xml', '/admin', '/admin/appointments', '/admin/booking', '/admin/pages', '/admin/menus', '/admin/services', '/admin/customize', '/admin/backups', '/admin/profile'];
    $count = function () use ($pages) {
        return collect($pages)->mapWithKeys(function ($page) {
            Cache::flush();
            DB::flushQueryLog();
            DB::enableQueryLog();
            $status = $this->get($page)->status();
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return [$page => $status === 200 ? $queries : "status $status"];
        })->all();
    };

    grow();
    $count(); // the first visit also reads outside calendars once
    $few = $count();
    grow();
    grow();
    $many = $count();

    $grew = collect($many)->filter(fn ($n, $page) => $n !== $few[$page])->map(fn ($n, $page) => "{$few[$page]} -> $n")->all();
    expect($grew)->toBe([]);
    expect(collect($many)->filter(fn ($n) => ! is_int($n))->all())->toBe([]);
});

test('booking costs the same however long the history is', function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-01 12:00', 'UTC'));
    $service = BookingService::create(['name' => 'S', 'minutes' => 50, 'price_cents' => 15000]);
    $measure = function (string $email, int $day) use ($service) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Booking::book($service, CarbonImmutable::parse("2027-03-$day 10:00", Booking::timezone()), ['name' => 'N', 'email' => $email, 'phone' => null], byOwner: true);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $measure('warm@example.com', 28);
    $first = $measure('a@example.com', 1);
    foreach (range(2, 12) as $d) {
        $measure("x$d@example.com", $d);
    }

    expect($measure('new@example.com', 20))->toBe($first);
});
