<?php

use App\Mail\Notice;
use App\Models\Appointment;
use App\Models\AppointmentPayment;
use App\Models\AvailabilityHour;
use App\Models\BookingService;
use App\Models\ClientType;
use App\Models\OutsideBooking;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Backup;
use App\Support\Booking;
use App\Support\Content;
use App\Support\ExampleData;
use App\Support\OutsideBookings;
use App\Support\Payments;
use App\Support\Secrets;
use App\Support\Sms;
use App\Support\Square;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    Http::preventStrayRequests();
    $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', '-07:00')); // Monday
    $this->service = BookingService::create(['name' => 'Individual', 'minutes' => 50, 'price_cents' => 15000]);
    AvailabilityHour::create(['weekday' => 2, 'opens' => '09:00', 'closes' => '12:00']);
    SiteSetting::set('booking_enabled', '1');
    $this->nine = CarbonImmutable::parse('2027-01-05 09:00', '-07:00');
    $this->client = ['name' => 'Test Client', 'email' => 'test@example.com'];
});

test('a visitor books a time and it cannot be booked twice', function () {
    $this->get(route('book', ['session' => 'individual']))->assertOk()->assertSee('9:00 am');
    $form = ['service' => 'individual', 'start' => $this->nine->toIso8601String(), 'consent' => '1'] + $this->client;

    $this->post(route('book.store'), $form)->assertRedirect(Appointment::first()?->manageUrl() ?? null);
    expect(Appointment::count())->toBe(1);
    $this->post(route('book.store'), $form)->assertSessionHasErrors('start');
    // Overlaps, including the break between sessions, are refused as well.
    $this->post(route('book.store'), ['start' => $this->nine->addMinutes(30)->toIso8601String()] + $form)->assertSessionHasErrors('start');
    expect(Appointment::count())->toBe(1);
    Mail::assertSent(Notice::class, fn ($m) => $m->hasTo('test@example.com'));
});

test('client details are encrypted in the database', function () {
    Booking::book($this->service, $this->nine, $this->client);

    expect(DB::table('appointments')->value('name'))->not->toContain('Test Client')
        ->and(Appointment::first()->name)->toBe('Test Client');
});

test('a client can move and cancel with their link, and not with a wrong one', function () {
    $a = Booking::book($this->service, $this->nine, $this->client);
    // The private link must never be offered for sharing.
    $this->get($a->manageUrl())->assertOk()->assertSee($a->reference)->assertDontSee('Share this page');
    $this->get(route('book.manage', [$a->reference, 'wrong']))->assertNotFound();

    $this->travel(-2)->days();
    $this->post(route('book.reschedule', [$a->reference, $a->token]), ['start' => $this->nine->addHours(2)->toIso8601String()])->assertSessionHasNoErrors();
    expect($a->fresh()->localStart()->format('H:i'))->toBe('11:00');
    $this->post(route('book.cancel', [$a->reference, $a->token]));
    expect($a->fresh()->status)->toBe('cancelled');
});

test('a busy google calendar time cannot be booked, and an unreadable calendar offers nothing', function () {
    SiteSetting::set('google_calendar_id', 'carl@example.com');
    Secrets::set('google_key', json_encode(['client_email' => 'x@y.iam', 'private_key' => 'unused']));
    Cache::put('google-token:'.md5('x@y.iam'), 'token', 600);
    Http::fake(['*/freeBusy' => Http::sequence()
        ->push(['calendars' => ['carl@example.com' => ['busy' => [['start' => '2027-01-05T16:00:00Z', 'end' => '2027-01-05T17:00:00Z']]]]])
        ->push(['calendars' => ['carl@example.com' => ['errors' => [['reason' => 'notFound']]]]])]);

    $slots = collect(Booking::slots(50)['2027-01-05'] ?? [])->map->format('H:i');
    expect($slots)->not->toContain('09:00')->toContain('10:30');
    expect(fn () => Booking::slots(50))->toThrow(RuntimeException::class);
});

test('a signed square notice marks the appointment paid, an unsigned one is refused', function () {
    $a = Booking::book($this->service, $this->nine, $this->client);
    $a->update(['square_order_id' => 'order1']);
    Secrets::set('square_webhook_key', 'secret');
    $body = json_encode(['data' => ['object' => ['payment' => ['id' => 'p1', 'order_id' => 'order1', 'status' => 'COMPLETED', 'amount_money' => ['amount' => 15000], 'receipt_url' => 'https://squareup.com/receipt/x']]]]);
    $send = fn (string $signature) => $this->call('POST', route('square.webhook'), server: ['HTTP_X_SQUARE_HMACSHA256_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], content: $body);

    $send('nonsense')->assertForbidden();
    expect($a->fresh()->payment_status)->toBe('unpaid');
    $send(base64_encode(hash_hmac('sha256', route('square.webhook').$body, 'secret', true)))->assertNoContent();
    expect($a->fresh()->payment_status)->toBe('paid')->and($a->fresh()->receipt_url)->toContain('receipt');
});

test('the owner records cash payments', function () {
    $a = Booking::book($this->service, $this->nine, $this->client);
    $this->actingAs(User::factory()->create());
    $this->get(route('admin.appointments'))->assertOk()->assertSee('Test Client');
    $this->put(route('admin.appointments.update', $a), ['action' => 'paid', 'method' => 'cash', 'amount' => '150']);
    expect($a->fresh()->paid_cents)->toBe(15000)->and($a->fresh()->payment_method)->toBe('cash');
    $this->get(route('admin.booking'))->assertOk();
    $this->get(route('admin.backups'))->assertOk();
});

test('the policy pages stop describing an outside booking provider once booking is on', function () {
    $this->get(route('privacy'))->assertSee('Online booking')->assertDontSee('separate booking provider');
    $this->get(route('terms'))->assertDontSee('Third-party booking');
});

test('reminders go out once', function () {
    Booking::book($this->service, $this->nine->addWeek(), $this->client);
    $this->travelTo($this->nine->addWeek()->subHours(3));

    expect(Booking::housekeeping())->toBe(1)->and(Booking::housekeeping())->toBe(0);
});

test('an encrypted backup restores bookings and uploaded files, and needs the password', function () {
    $this->app->useStoragePath($dir = sys_get_temp_dir().'/carl-test-'.uniqid());
    File::ensureDirectoryExists($dir.'/app/public/uploads');
    File::ensureDirectoryExists($dir.'/logs');
    File::put($dir.'/app/public/uploads/photo.jpg', 'picture');
    Secrets::set('backup_password', 'a long test password');
    Booking::book($this->service, $this->nine, $this->client);

    $path = Backup::make();
    $zip = new ZipArchive;
    $zip->open($path);
    expect($zip->getFromName('booking.json'))->toBeFalse(); // unreadable without the password
    $zip->close();
    expect(Content::toJson())->not->toContain('backup_password');

    Appointment::query()->delete();
    File::delete($dir.'/app/public/uploads/photo.jpg');
    Backup::restore($path);

    expect(Appointment::first()->email)->toBe('test@example.com')->and(File::get($dir.'/app/public/uploads/photo.jpg'))->toBe('picture');

    SiteSetting::set('backup_email', 'owner@example.com');
    Backup::email($path);
    Mail::assertSent(Notice::class, fn ($m) => $m->hasTo('owner@example.com') && $m->file === $path);
    File::deleteDirectory($dir);
});

test('winter times in Kelowna are on UTC-7 even with old time zone data', function () {
    expect(Booking::book($this->service, $this->nine, $this->client)->starts_at->format('H:i'))->toBe('16:00')
        ->and(Appointment::first()->when())->toContain('9:00 am (Kelowna time)');
});

test('entries made outside the website are listed and announced without their titles', function () {
    SiteSetting::set('google_calendar_id', 'carl@example.com');
    SiteSetting::set('booking_notify_email', 'owner@example.com');
    SiteSetting::set('outside_synced_google', now()->subHour()->toIso8601String());
    Secrets::set('google_key', json_encode(['client_email' => 'x@y.iam', 'private_key' => 'unused']));
    Cache::put('google-token:'.md5('x@y.iam'), 'token', 600);
    Http::fake(['*/events*' => Http::response(['items' => [['id' => 'e1', 'summary' => 'Private Person', 'created' => now()->toIso8601String(), 'start' => ['dateTime' => '2027-01-06T17:00:00Z'], 'end' => ['dateTime' => '2027-01-06T18:00:00Z']]]]), '*/freeBusy' => Http::response(['calendars' => ['carl@example.com' => ['busy' => []]]])]);

    Booking::housekeeping();
    Mail::assertSent(Notice::class, fn ($m) => $m->hasTo('owner@example.com') && str_contains($m->body, '10:00 am') && ! str_contains($m->body, 'Private'));
    $this->actingAs(User::factory()->create())->get(route('admin.appointments'))->assertSee('Private Person');
});

test('a payment through the owners own square link is found by email and fee', function () {
    $this->service->update(['payment_link' => 'https://square.link/u/abc']);
    $a = Booking::book($this->service, $this->nine, $this->client);
    Secrets::set('square_token', 'token');
    SiteSetting::set('square_location', 'L1');
    expect(Square::checkoutUrl($a))->toBe('https://square.link/u/abc');

    $payment = ['id' => 'p9', 'order_id' => 'other', 'status' => 'COMPLETED', 'buyer_email_address' => 'Test@Example.com', 'amount_money' => ['amount' => 15000], 'created_at' => now()->toIso8601String()];
    Http::fake(['*/v2/payments*' => Http::sequence()
        ->push(['payments' => [['id' => 'p8', 'buyer_email_address' => 'someone@else.com'] + $payment]])
        ->push(['payments' => [$payment]])
        ->push(['payments' => [['refunded_money' => ['amount' => 15000]] + $payment]])]);

    Square::sync();
    expect($a->fresh()->payment_status)->toBe('unpaid');
    Square::sync();
    expect($a->fresh()->payment_status)->toBe('paid')->and($a->fresh()->square_payment_id)->toBe('p9');
    Square::sync();
    expect($a->fresh()->payment_status)->toBe('refunded');
});

test('booking setup saves sessions and hours, and keeps what was typed when something is wrong', function () {
    $this->actingAs(User::factory()->create());
    $form = ['booking_timezone' => 'America/Vancouver', 'booking_buffer' => 15, 'booking_notice' => 24, 'booking_max_days' => 60,
        'booking_step' => 30, 'booking_cancel_hours' => 24, 'booking_reminder_hours' => 24, 'square_env' => 'production',
        'services' => ['new_1' => ['name' => 'Couples', 'minutes' => '', 'price' => '200', 'payment_link' => 'square.link/u/abc', 'is_active' => '1']],
        'hours' => [1 => [['opens' => '09:00', 'closes' => '17:00']]]];

    $this->from(route('admin.booking'))->put(route('admin.booking.update'), $form)->assertSessionHasErrors('services.new_1.minutes');
    $this->get(route('admin.booking'))->assertSee('value="Couples"', false)->assertSee('value="https://square.link/u/abc"', false);

    $form['services']['new_1']['minutes'] = 80;
    $this->put(route('admin.booking.update'), $form)->assertSessionHasNoErrors();
    expect(BookingService::where('name', 'Couples')->value('payment_link'))->toBe('https://square.link/u/abc')
        ->and(AvailabilityHour::where('weekday', 1)->value('closes'))->toBe('17:00');
});

test('the payment link and fee follow the weekday and the client type the owner sets', function () {
    $this->service->update(['payment_link' => 'https://square.link/u/any', 'links' => [
        ['tier' => 'Regular', 'days' => [2], 'price_cents' => 18000, 'url' => 'https://square.link/u/tue'],
        ['tier' => 'VIP', 'days' => [], 'price_cents' => 12000, 'url' => 'https://square.link/u/vip'],
    ]]);
    expect($this->service->offer('Regular', 3))->toBe(['price_cents' => 15000, 'payment_link' => 'https://square.link/u/any']);

    $a = Booking::book($this->service, $this->nine, $this->client);
    expect($a->payment_link)->toBe('https://square.link/u/tue')->and($a->price_cents)->toBe(18000);

    $this->actingAs(User::factory()->create())->put(route('admin.appointments.update', $a), ['action' => 'tier', 'tier' => 'VIP'])->assertSessionHasNoErrors();
    expect($a->fresh()->payment_link)->toBe('https://square.link/u/vip')->and($a->fresh()->price_cents)->toBe(12000);

    // A visitor using the same email does not get the VIP rate; the owner's own entry does.
    expect(Booking::book($this->service, $this->nine->addHours(2), $this->client)->tier)->toBeNull();
    expect(Booking::knownTier($this->client['email']))->toBe('VIP');
    Appointment::where('id', '!=', $a->id)->delete();
    expect(Booking::book($this->service, $this->nine->addHours(2), $this->client, byOwner: true)->tier)->toBe('VIP');
    $this->get(route('admin.appointments'))->assertOk()->assertSee('Set client type');
});

test('extra payment rows are saved, and overlapping ones are refused', function () {
    $this->actingAs(User::factory()->create());
    $row = ['tier' => 'VIP', 'days' => ['1', '2'], 'price' => '120', 'url' => 'square.link/u/vip'];
    $form = ['booking_timezone' => 'America/Vancouver', 'booking_buffer' => 15, 'booking_notice' => 24, 'booking_max_days' => 60,
        'booking_step' => 30, 'booking_cancel_hours' => 24, 'booking_reminder_hours' => 24, 'square_env' => 'production',
        'services' => [$this->service->id => ['name' => 'Individual', 'minutes' => 50, 'price' => '150', 'links' => [$row, $row]]]];

    $this->put(route('admin.booking.update'), $form)->assertSessionHasErrors('services');
    $this->get(route('admin.booking'))->assertOk()->assertSee('https://square.link/u/vip');

    $form['services'][$this->service->id]['links'] = [$row];
    $this->put(route('admin.booking.update'), $form)->assertSessionHasNoErrors();
    expect($this->service->fresh()->links)->toBe([['tier' => 'VIP', 'days' => [1, 2], 'price_cents' => 12000, 'url' => 'https://square.link/u/vip']]);
});

test('weekends can be opened for booking and can have their own link', function () {
    AvailabilityHour::create(['weekday' => 6, 'opens' => '10:00', 'closes' => '12:00']);
    AvailabilityHour::create(['weekday' => 0, 'opens' => '10:00', 'closes' => '12:00']);
    $this->service->update(['links' => [['tier' => 'Regular', 'days' => [0, 6], 'price_cents' => 20000, 'url' => 'https://square.link/u/weekend']]]);

    foreach (['2027-01-09', '2027-01-10'] as $date) { // Saturday, Sunday
        $a = Booking::book($this->service, CarbonImmutable::parse("$date 10:00", '-07:00'), $this->client);
        expect($a->payment_link)->toBe('https://square.link/u/weekend')->and($a->price_cents)->toBe(20000);
        $this->get($a->manageUrl())->assertOk()->assertSee('200.00 CAD')->assertSee($a->reference);
    }
});

test('a square appointment is stored and its time is no longer offered, until it is cancelled there', function () {
    Secrets::set('square_token', 'token');
    SiteSetting::set('square_location', 'L1');
    $booking = ['id' => 'sq1', 'status' => 'ACCEPTED', 'start_at' => '2027-01-05T16:00:00Z', 'appointment_segments' => [['duration_minutes' => 60]]];
    $live = true;
    Http::fake(function ($request) use (&$live, $booking) {
        return Http::response(str_contains($request->url(), '/v2/bookings') && $live ? ['bookings' => [$booking]] : []);
    });

    OutsideBookings::sync();
    expect(OutsideBooking::count())->toBe(1)
        ->and(collect(Booking::slots(50)['2027-01-05'])->map->format('H:i'))->not->toContain('09:00');

    $live = false;
    OutsideBookings::sync();
    expect(OutsideBooking::count())->toBe(0);
});

test('a google appointment page is embedded on fees and booking', function () {
    SiteSetting::set('booking_enabled', '0');
    SiteSetting::set('booking_links', json_encode([['label' => '', 'url' => 'https://calendar.google.com/calendar/u/0/appointments/schedules/AcZssZ0abc_-1']]));
    $this->get(route('book'))->assertOk()->assertSee('https://calendar.google.com/calendar/appointments/schedules/AcZssZ0abc_-1?gv=true', false);
});

test('book a session opens our booking page with the google link and ways to pay', function () {
    SiteSetting::set('booking_enabled', '0');
    SiteSetting::set('booking_links', json_encode([['label' => '', 'url' => 'https://calendar.app.google/abc']]));
    $this->service->update(['payment_link' => 'https://square.link/u/abc']);

    $this->get('/')->assertSee('href="'.route('book').'"', false)->assertDontSee('calendar.app.google');
    $this->get(route('book'))->assertOk()->assertSee('Book with Google Calendar')->assertSee('https://square.link/u/abc')->assertSee('E-transfer')->assertSee('Cash');
});

test('the client says how they will pay when booking on the website', function () {
    $this->post(route('book.store'), ['service' => 'individual', 'start' => $this->nine->toIso8601String(), 'consent' => '1', 'pay_with' => 'cash'] + $this->client);
    expect(Appointment::first()->pay_with)->toBe('cash');
    $this->get(Appointment::first()->manageUrl())->assertSee('pay cash at your session');
});

test('google short links are embedded and available days are shown on a calendar', function () {
    SiteSetting::set('booking_links', json_encode([['label' => '', 'url' => 'https://calendar.app.google/short1']]));
    Http::fake(['calendar.app.google/*' => Http::response('', 302, ['Location' => 'https://calendar.google.com/calendar/appointments/schedules/AcZlong_1'])]);

    $this->get(route('book', ['session' => 'individual']))->assertOk()
        ->assertSee('schedules/AcZlong_1?gv=true', false)
        ->assertSee('January 2027')->assertSee('Tuesday, January 5, available')->assertDontSee('Wednesday, January 6, available');
});

test('the owner manages client types, with an optional fee that new appointments of that type use', function () {
    $this->actingAs(User::factory()->create());
    $vip = ClientType::where('name', 'VIP')->first();
    $a = Booking::book($this->service, $this->nine, $this->client + ['tier' => 'VIP'], byOwner: true);
    $form = ['booking_timezone' => 'America/Vancouver', 'booking_buffer' => 15, 'booking_notice' => 24, 'booking_max_days' => 60,
        'booking_step' => 30, 'booking_cancel_hours' => 24, 'booking_reminder_hours' => 24, 'square_env' => 'production',
        'types' => [$vip->id => ['name' => 'Priority', 'price' => '99', 'order' => 1], 'new_1' => ['name' => 'Student', 'price' => '', 'order' => 2]]];

    $this->put(route('admin.booking.update'), $form)->assertSessionHasNoErrors();
    expect(Booking::tiers())->toBe(['Regular', 'Priority', 'Student'])
        ->and($a->fresh()->tier)->toBe('Priority')
        ->and($this->service->offer('Priority', 2)['price_cents'])->toBe(9900)
        ->and($this->service->offer('Student', 2)['price_cents'])->toBe(15000);
    $this->get(route('admin.booking'))->assertOk()->assertSee('Priority');
});

test('example data fills only what is missing and leaves booking off', function () {
    SiteSetting::set('booking_enabled', '0');
    AvailabilityHour::query()->delete();
    ExampleData::fill();

    expect(BookingService::count())->toBe(1)->and(AvailabilityHour::count())->toBe(10)
        ->and(SiteSetting::get('etransfer_note'))->toStartWith('EXAMPLE')->and(Booking::enabled())->toBeFalse();
});

test('an e-transfer booking is emailed what to send', function () {
    SiteSetting::set('etransfer_note', 'Send to pay@example.com.');
    $a = Booking::book($this->service, $this->nine, $this->client + ['pay_with' => 'etransfer']);
    Mail::assertSent(Notice::class, fn ($m) => $m->hasTo('test@example.com') && str_contains($m->body, 'pay@example.com') && str_contains($m->body, $a->reference) && str_contains($m->body, '$150.00') && str_contains($m->body, $a->manageUrl()));
});

test('a text reminder goes once, only to a client who asked, and names no practice', function () {
    SiteSetting::set('sms_sid', 'AC'.str_repeat('a', 32));
    SiteSetting::set('sms_from', '+12505550100');
    Secrets::set('sms_token', 'token');
    Http::fake(['api.twilio.com/*' => Http::response([], 201)]);
    $this->post(route('book.store'), ['service' => 'individual', 'start' => $this->nine->toIso8601String(), 'consent' => '1', 'sms_ok' => '1', 'phone' => '(250) 555-0123'] + $this->client);
    Booking::book($this->service, $this->nine->addHours(2), ['name' => 'No texts', 'email' => 'other@example.com', 'phone' => '250-555-0199']);

    $this->travelTo($this->nine->subHours(20));
    Booking::housekeeping();
    Booking::housekeeping();

    Http::assertSentCount(1);
    Http::assertSent(fn ($r) => $r['To'] === '+12505550123' && str_contains($r['Body'], '9:00 am') && ! str_contains($r['Body'], 'Carl'));
});

test('without a text account no box is offered and nothing is sent', function () {
    $this->get(route('book', ['session' => 'individual']))->assertDontSee('name="sms_ok"', false);
    expect(Sms::enabled())->toBeFalse()->and(Sms::number('555'))->toBeNull()->and(Sms::number('+44 20 7946 0958'))->toBe('+442079460958');
});

test('saving a square token finds the canadian location', function () {
    $this->actingAs(User::factory()->create());
    Http::fake(['*/v2/locations' => Http::response(['locations' => [['id' => 'USD1', 'status' => 'ACTIVE', 'currency' => 'USD'], ['id' => 'CAD1', 'status' => 'ACTIVE', 'currency' => 'CAD']]])]);
    $this->put(route('admin.booking.update'), ['booking_timezone' => 'America/Vancouver', 'booking_buffer' => 15, 'booking_notice' => 24, 'booking_max_days' => 60,
        'booking_step' => 30, 'booking_cancel_hours' => 24, 'booking_reminder_hours' => 24, 'square_env' => 'sandbox', 'square_token' => 'token'])->assertSessionHasNoErrors();

    expect(SiteSetting::get('square_location'))->toBe('CAD1');
    Http::assertSent(fn ($r) => str_starts_with($r->url(), 'https://connect.squareupsandbox.com/'));
});

test('a checkout is still made when square refuses the client email', function () {
    Secrets::set('square_token', 'token');
    SiteSetting::set('square_location', 'L1');
    $a = Booking::book($this->service, $this->nine, $this->client);
    Http::fake(['*/payment-links' => Http::sequence()
        ->push(['errors' => [['field' => 'pre_populated_data.buyer_email']]], 400)
        ->push(['payment_link' => ['url' => 'https://sandbox.square.link/u/x', 'order_id' => 'o1']])]);

    expect(Square::checkoutUrl($a))->toBe('https://sandbox.square.link/u/x');
});

test('booking addresses name the session and never carry a database number', function () {
    $second = BookingService::create(['name' => 'Couples counselling', 'minutes' => 80]);

    $this->get(route('book'))->assertOk()->assertSee('session=couples-counselling')->assertDontSee('service=')->assertDontSee('value="'.$second->id.'"', false);
    $this->get(route('book', ['session' => 'couples-counselling']))->assertOk()->assertSee('name="service" value="couples-counselling"', false);
    $this->post(route('book.store'), ['service' => (string) $second->id, 'start' => $this->nine->toIso8601String(), 'consent' => '1'] + $this->client)->assertNotFound();
});

test('a client can save the appointment to a calendar without naming the practice', function () {
    $a = Booking::book($this->service, $this->nine, $this->client);

    $this->get(route('book.calendar', [$a->reference, $a->token]))->assertOk()->assertSee('BEGIN:VEVENT')->assertDontSee('Individual');
    $this->get(route('book.calendar', [$a->reference, str_repeat('x', 40)]))->assertNotFound();
});

test('a square account without appointments is not reported as a failure', function () {
    $this->actingAs(User::factory()->create());
    Secrets::set('square_token', 'token');
    SiteSetting::set('square_location', 'L1');
    Http::fake(['*/v2/bookings*' => Http::response(['errors' => [['detail' => 'Merchant not onboarded to Appointments']]], 401)]);
    Booking::book($this->service, $this->nine, $this->client);

    $this->get(route('admin.appointments'))->assertOk()->assertSee('Manage')->assertDontSee('could not be read');
});

test('moving or deleting an entry in google calendar moves or cancels the appointment', function () {
    SiteSetting::set('google_calendar_id', 'me@example.com');
    Secrets::set('google_key', json_encode(['client_email' => 'svc@example.com']));
    Cache::put('google-token:'.md5('svc@example.com'), 'token', 3000);
    $moved = $this->nine->addDay()->utc();
    $answer = ['status' => 'confirmed', 'start' => ['dateTime' => $moved->toIso8601String()], 'end' => ['dateTime' => $moved->addMinutes(50)->toIso8601String()]];
    Http::fake(function ($request) use (&$answer) {
        return match (true) {
            str_contains($request->url(), 'freeBusy') => Http::response(['calendars' => ['me@example.com' => ['busy' => []]]]),
            $request->method() === 'POST' => Http::response(['id' => 'ev1']),
            str_contains($request->url(), '/events/ev1') => Http::response($answer),
            default => Http::response(['items' => []]),
        };
    });
    $a = Booking::book($this->service, $this->nine, $this->client);

    Booking::pull();
    expect($a->fresh()->starts_at->equalTo($moved))->toBeTrue();

    $answer = ['status' => 'cancelled'];
    Booking::pull();
    expect($a->fresh()->status)->toBe('cancelled');
});

test('an entry the calendar does not know cancels nothing', function () {
    SiteSetting::set('google_calendar_id', 'me@example.com');
    Secrets::set('google_key', json_encode(['client_email' => 'svc@example.com']));
    Cache::put('google-token:'.md5('svc@example.com'), 'token', 3000);
    Http::fake(['*/freeBusy' => Http::response(['calendars' => ['me@example.com' => ['busy' => []]]]), '*/events/ev1' => Http::response([], 404),
        '*' => Http::response(['id' => 'ev1', 'items' => []])]);
    $a = Booking::book($this->service, $this->nine, $this->client);

    Booking::pull();
    expect($a->fresh()->status)->toBe('booked');
});

test('every way of paying blocks the time and writes to the calendar', function () {
    SiteSetting::set('google_calendar_id', 'me@example.com');
    Secrets::set('google_key', json_encode(['client_email' => 'svc@example.com']));
    Cache::put('google-token:'.md5('svc@example.com'), 'token', 3000);
    Http::fake(['*/freeBusy' => Http::response(['calendars' => ['me@example.com' => ['busy' => []]]]), '*' => Http::response(['id' => 'ev', 'items' => []])]);

    foreach (['cash', 'etransfer', 'square', null] as $i => $pay) {
        $start = $this->nine->addWeeks($i);
        $a = Booking::book($this->service, $start, ['pay_with' => $pay] + $this->client);
        expect($a->google_event_id)->toBe('ev')->and(Booking::isFree($start, 50))->toBeFalse();
    }
});

test('a restore works on a server that already holds its own saved password', function () {
    SiteSetting::set('brand_name', 'Restored name');
    $json = Content::toJson();
    SiteSetting::query()->delete();
    $taken = SiteSetting::max('id');
    $first = json_decode($json, true)['site_settings'][0]['id'];
    DB::table('site_settings')->insert(['id' => $first, 'key' => 'backup_password', 'value' => 'kept', 'group' => 'backup']);

    Content::restore($json);

    expect(SiteSetting::get('brand_name'))->toBe('Restored name')->and(DB::table('site_settings')->where('key', 'backup_password')->count())->toBe(1);
});

test('a partial refund leaves the appointment paid', function () {
    $a = Booking::book($this->service, $this->nine, $this->client);
    $a->update(['square_order_id' => 'o1']);
    Square::apply(['data' => ['object' => ['payment' => ['id' => 'p1', 'order_id' => 'o1', 'status' => 'COMPLETED', 'amount_money' => ['amount' => 15000]]]]]);
    $refund = fn (int $cents) => ['data' => ['object' => ['refund' => ['status' => 'COMPLETED', 'payment_id' => 'p1', 'amount_money' => ['amount' => $cents]]]]];

    Square::apply($refund(2000));
    expect($a->fresh()->payment_status)->toBe('paid');
    Square::apply($refund(15000));
    expect($a->fresh()->payment_status)->toBe('refunded');
});

test('a payment on an earlier checkout page still finds the appointment', function () {
    $a = Booking::book($this->service, $this->nine, $this->client);
    $a->update(['square_order_id' => 'new', 'earlier_square_orders' => 'old']);

    Square::apply(['data' => ['object' => ['payment' => ['id' => 'p', 'order_id' => 'old', 'status' => 'COMPLETED', 'amount_money' => ['amount' => 15000]]]]]);

    expect($a->fresh()->payment_status)->toBe('paid');
});

test('changing square mode looks the location up again', function () {
    $this->actingAs(User::factory()->create());
    Secrets::set('square_token', 'test-token');
    SiteSetting::set('square_env', 'sandbox');
    SiteSetting::set('square_location', 'SANDBOX1');
    Http::fake(['*/v2/locations' => Http::response(['locations' => [['id' => 'LIVE1', 'status' => 'ACTIVE', 'currency' => 'CAD']]])]);

    $this->put(route('admin.booking.update'), ['booking_timezone' => 'America/Vancouver', 'booking_buffer' => 15, 'booking_notice' => 24, 'booking_max_days' => 60,
        'booking_step' => 30, 'booking_cancel_hours' => 24, 'booking_reminder_hours' => 24, 'square_env' => 'production', 'square_location' => 'SANDBOX1', 'square_token' => 'live-token'])->assertSessionHasNoErrors();

    expect(SiteSetting::get('square_location'))->toBe('LIVE1');
});

test('one email address cannot fill the diary', function () {
    foreach (range(0, 5) as $week) {
        Booking::book($this->service, $this->nine->addWeeks($week), $this->client);
    }

    $this->post(route('book.store'), ['service' => 'individual', 'start' => $this->nine->addDay()->toIso8601String(), 'consent' => '1'] + $this->client)->assertSessionHasErrors('start');
    expect(Appointment::count())->toBe(6);
});

test('cancelling after saving to a calendar returns to the appointment page', function () {
    $a = Booking::book($this->service, $this->nine, $this->client);

    $this->from(route('book.calendar', [$a->reference, $a->token]))->post(route('book.cancel', [$a->reference, $a->token]))->assertRedirect($a->manageUrl());
});

test('a cancelled or future appointment cannot be moved or completed by a stale admin page', function () {
    $this->actingAs(User::factory()->create());
    $a = Booking::book($this->service, $this->nine, $this->client);

    $this->put(route('admin.appointments.update', $a), ['action' => 'completed'])->assertSessionHasErrors();
    Booking::cancel($a);
    $this->put(route('admin.appointments.update', $a), ['action' => 'move', 'start' => '2027-02-01T10:00'])->assertSessionHasErrors();
    expect($a->fresh()->status)->toBe('cancelled');
});

test('undoing a square payment stays undone at the next reading', function () {
    $this->actingAs(User::factory()->create());
    $a = Booking::book($this->service, $this->nine, $this->client);
    $a->update(['square_order_id' => 'o1']);
    $payment = ['data' => ['object' => ['payment' => ['id' => 'p1', 'order_id' => 'o1', 'status' => 'COMPLETED', 'amount_money' => ['amount' => 15000]]]]];
    Square::apply($payment);

    $this->put(route('admin.appointments.update', $a), ['action' => 'unpaid']);
    Square::apply($payment);

    expect($a->fresh()->payment_status)->toBe('unpaid');
});

test('a merged busy block does not stop an appointment being nudged', function () {
    SiteSetting::set('booking_buffer', '0');
    $a = Booking::book($this->service, $this->nine->addHour(), $this->client);
    SiteSetting::set('google_calendar_id', 'me@example.com');
    Secrets::set('google_key', json_encode(['client_email' => 'svc@example.com']));
    Cache::put('google-token:'.md5('svc@example.com'), 'token', 3000);
    // Its own 10:00 to 10:50, joined to another entry that follows.
    Http::fake(['*/freeBusy' => Http::response(['calendars' => ['me@example.com' => ['busy' => [
        ['start' => $this->nine->addHour()->utc()->toIso8601String(), 'end' => $this->nine->addHours(3)->utc()->toIso8601String()]]]]])]);

    expect(Booking::isFree($this->nine->addMinutes(30)->addHour()->subHour(), 50, $a))->toBeTrue()
        ->and(Booking::isFree($this->nine->addHours(2), 50, $a))->toBeFalse();
});

function squarePaid(string $id, int $cents, string $order = 'o1', array $extra = []): void
{
    Square::apply(['data' => ['object' => ['payment' => $extra + ['id' => $id, 'order_id' => $order, 'status' => 'COMPLETED', 'amount_money' => ['amount' => $cents, 'currency' => 'CAD']]]]]);
}

test('what square received is what is recorded, and a short payment stays owing', function () {
    $a = Booking::book($this->service, $this->nine, $this->client);
    $a->update(['square_order_id' => 'o1']);

    squarePaid('p1', 10000);
    squarePaid('p1', 10000);
    expect($a->fresh()->payment_status)->toBe('part_paid')->and($a->fresh()->paid_cents)->toBe(10000)->and(Payments::balance($a))->toBe(5000);

    squarePaid('p2', 5000);
    expect($a->fresh()->payment_status)->toBe('paid')->and($a->fresh()->paid_cents)->toBe(15000)->and(AppointmentPayment::count())->toBe(2);
});

test('paying more than the fee records the amount actually paid', function () {
    $a = Booking::book($this->service, $this->nine, $this->client);
    $a->update(['square_order_id' => 'o1']);

    squarePaid('p1', 17000);

    expect($a->fresh()->paid_cents)->toBe(17000)->and($a->fresh()->payment_status)->toBe('paid')->and($a->fresh()->price_cents)->toBe(15000);
});

test('money in another currency or at another location is not counted', function () {
    SiteSetting::set('square_location', 'L1');
    $a = Booking::book($this->service, $this->nine, $this->client);
    $a->update(['square_order_id' => 'o1']);

    squarePaid('p1', 15000, extra: ['amount_money' => ['amount' => 15000, 'currency' => 'USD']]);
    squarePaid('p2', 15000, extra: ['location_id' => 'SOMEWHERE']);

    expect($a->fresh()->payment_status)->toBe('unpaid')->and(AppointmentPayment::count())->toBe(0);
});

test('a refund is never undone by an older notice arriving late', function () {
    $a = Booking::book($this->service, $this->nine, $this->client);
    $a->update(['square_order_id' => 'o1']);
    squarePaid('p1', 15000, extra: ['refunded_money' => ['amount' => 15000]]);
    squarePaid('p1', 15000);

    expect($a->fresh()->payment_status)->toBe('refunded')->and($a->fresh()->paid_cents)->toBe(0);
});

test('a payment is stored whole or not at all', function () {
    $a = Booking::book($this->service, $this->nine, $this->client);
    Appointment::updating(fn () => throw new RuntimeException('disk full'));

    expect(fn () => Payments::record($a, 'cash', 15000))->toThrow(RuntimeException::class);
    expect(AppointmentPayment::count())->toBe(0);
    Appointment::flushEventListeners();
});

test('a link payment of a different amount is recorded as paid, not as the fee', function () {
    $this->service->update(['payment_link' => 'https://square.link/u/own']);
    $a = Booking::book($this->service->fresh(), $this->nine, $this->client);
    Secrets::set('square_token', 'token');
    SiteSetting::set('square_location', 'L1');
    $payment = ['id' => 'x1', 'status' => 'COMPLETED', 'buyer_email_address' => $this->client['email'], 'amount_money' => ['amount' => 12000], 'created_at' => now()->toIso8601String()];
    Http::fake(['*/v2/payments*' => Http::response(['payments' => [$payment]])]);

    Square::sync();

    expect($a->fresh()->paid_cents)->toBe(12000)->and($a->fresh()->payment_status)->toBe('part_paid');
});
