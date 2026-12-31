<?php

namespace App\Support;

use App\Mail\Notice;
use App\Models\Appointment;
use App\Models\AvailabilityHour;
use App\Models\BlockedPeriod;
use App\Models\BookingService;
use App\Models\ClientType;
use App\Models\OutsideBooking;
use App\Models\SiteSetting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** The website's own booking: availability, no double booking, calendar and emails. */
class Booking
{
    public const DEFAULTS = [
        'booking_timezone' => 'America/Vancouver',
        'booking_buffer' => '15', 'booking_notice' => '24',
        'booking_max_days' => '60', 'booking_step' => '30', 'booking_cancel_hours' => '24', 'booking_reminder_hours' => '24',
    ];

    public static function setting(string $key): string
    {
        return (string) (SiteSetting::get($key) ?? self::DEFAULTS[$key] ?? '');
    }

    public static function enabled(): bool
    {
        return SiteSetting::get('booking_enabled') === '1';
    }

    /**
     * The practice's clock. British Columbia has stayed on UTC-7 all year since 2026, and a server
     * whose time zone data is older than that would show Kelowna an hour out every winter.
     */
    public static function timezone(): string
    {
        $zone = static::setting('booking_timezone');

        if ($zone === 'America/Vancouver' && (new DateTimeImmutable('2027-01-15', new DateTimeZone($zone)))->getOffset() !== -7 * 3600) {
            return '-07:00';
        }

        return $zone;
    }

    /** What clients read next to a time. */
    public static function zoneLabel(CarbonInterface $time): string
    {
        return static::setting('booking_timezone') === 'America/Vancouver' ? 'Kelowna time' : $time->format('T');
    }

    /** Booking notices go to the chosen address, or else to the public contact email. */
    public static function ownerEmail(): ?string
    {
        return SiteSetting::get('booking_notify_email') ?: SiteSetting::get('contact_email');
    }

    /**
     * Open start times between now and the furthest bookable day, on the practice's clock.
     * Throws when a connected calendar cannot be read: offering times blind would risk a clash.
     *
     * @return array<string, list<CarbonImmutable>> keyed by date
     */
    public static function slots(int $minutes, ?Appointment $moving = null): array
    {
        $tz = static::timezone();
        $now = CarbonImmutable::now($tz);
        $earliest = $now->addHours((int) static::setting('booking_notice'));
        $last = $now->addDays((int) static::setting('booking_max_days'))->endOfDay();
        $step = max(5, (int) static::setting('booking_step'));
        $taken = static::taken($now, $last, $moving);
        $hours = AvailabilityHour::orderBy('opens')->get()->groupBy('weekday');
        $slots = [];

        for ($day = $now->startOfDay(); $day <= $last; $day = $day->addDay()) {
            foreach ($hours->get($day->dayOfWeek, []) as $range) {
                $close = $day->setTimeFromTimeString($range->closes);

                for ($start = $day->setTimeFromTimeString($range->opens); $start->addMinutes($minutes) <= $close; $start = $start->addMinutes($step)) {
                    if ($start >= $earliest && ! static::clashes($start, $start->addMinutes($minutes), $taken)) {
                        $slots[$day->toDateString()][] = $start;
                    }
                }
            }
        }

        return $slots;
    }

    /** @return list<array{0: CarbonImmutable, 1: CarbonImmutable}> */
    private static function taken(CarbonImmutable $from, CarbonImmutable $to, ?Appointment $moving): array
    {
        $buffer = (int) static::setting('booking_buffer');
        $taken = Appointment::where('status', 'booked')->where('ends_at', '>', $from->utc()->subDay())
            ->when($moving, fn ($q) => $q->whereKeyNot($moving->getKey()))->get(['starts_at', 'ends_at'])
            ->map(fn ($a) => [CarbonImmutable::parse($a->starts_at)->subMinutes($buffer), CarbonImmutable::parse($a->ends_at)->addMinutes($buffer)])->all();

        foreach (BlockedPeriod::where('ends_at', '>', $from->utc())->get() as $b) {
            $taken[] = [CarbonImmutable::parse($b->starts_at), CarbonImmutable::parse($b->ends_at)];
        }

        // The stored copy covers Square, and Google while it is slow to reflect a change.
        foreach (OutsideBooking::where('ends_at', '>', $from->utc())->where('starts_at', '<', $to->utc())->get() as $o) {
            $taken[] = [CarbonImmutable::parse($o->starts_at)->subMinutes($buffer), CarbonImmutable::parse($o->ends_at)->addMinutes($buffer)];
        }

        if (GoogleCalendar::connected()) {
            foreach (GoogleCalendar::busy($from, $to) as [$start, $end]) {
                // The appointment being moved must not block itself. Google merges neighbouring
                // entries into one block, so only its own part is cut out.
                $parts = [[$start, $end]];

                if ($moving && $start < $moving->ends_at && $end > $moving->starts_at) {
                    $parts = [[$start, $start->max($moving->starts_at)->min($moving->starts_at)], [$end->min($moving->ends_at)->max($moving->ends_at), $end]];
                }

                foreach ($parts as [$a, $b]) {
                    if ($a < $b) {
                        $taken[] = [$a->subMinutes($buffer), $b->addMinutes($buffer)];
                    }
                }
            }
        }

        return $taken;
    }

    private static function clashes(CarbonImmutable $start, CarbonImmutable $end, array $taken): bool
    {
        foreach ($taken as [$from, $to]) {
            if ($start < $to && $end > $from) {
                return true;
            }
        }

        return false;
    }

    private static function isOpen(CarbonImmutable $start, int $minutes, ?Appointment $moving): bool
    {
        $local = $start->setTimezone(static::timezone());

        return collect(static::slots($minutes, $moving)[$local->toDateString()] ?? [])->contains(fn ($s) => $s->equalTo($start));
    }

    /**
     * Books a time, or returns null if someone got there first. The owner ($byOwner) may book
     * outside the public hours and notice, but never on top of another appointment.
     */
    public static function book(BookingService $service, CarbonImmutable $start, array $client, bool $byOwner = false): ?Appointment
    {
        // A visitor cannot claim a client type: typing someone's email must not reveal or borrow their
        // rate. The owner's own entries follow what that client was last time.
        $known = static::knownTier($client['email'] ?? null);
        $tier = $byOwner ? ($client['tier'] ?? $known ?? static::tiers()[0]) : static::tiers()[0];
        unset($client['tier']);

        // Google is asked live below; Square's bookings come from the copy, so read that day again.
        OutsideBookings::checkSquare($start);

        $appointment = Cache::lock('booking', 60)->block(15, function () use ($service, $start, $client, $byOwner, $tier) {
            if (! ($byOwner ? static::isFree($start, $service->minutes) : static::isOpen($start, $service->minutes, null))) {
                return null;
            }

            $appointment = Appointment::create($client + $service->offer($tier, $start->setTimezone(static::timezone())->dayOfWeek) + [
                // Only the owner's choice is remembered: a public booking is charged the default rate
                // without overwriting what the owner last gave this client.
                'booking_service_id' => $service->id, 'tier' => $byOwner ? $tier : null,
                'reference' => Str::upper(Str::random(8)), 'token' => Str::random(40),
                'service_name' => $service->name, 'minutes' => $service->minutes,
                'starts_at' => $start->utc(), 'ends_at' => $start->utc()->addMinutes($service->minutes),
            ]);
            static::sync($appointment);

            return $appointment;
        });

        if ($appointment) {
            static::tell($appointment, 'Your appointment is confirmed', 'Your appointment is confirmed.');
            static::tellOwner($appointment, ! $byOwner && $known && $known !== $tier ? "New appointment: this client was $known before, check the type" : 'New appointment');
        }

        return $appointment;
    }

    /** @return non-empty-list<string> the first is what every new client gets */
    public static function tiers(): array
    {
        // Lists ask for this once per row, so it is read once per request.
        if (! app()->bound('booking.tiers')) {
            app()->instance('booking.tiers', ClientType::orderBy('order')->orderBy('id')->pluck('name')->all() ?: ['Regular']);
        }

        return app('booking.tiers');
    }

    /** The client type last given to this email address. */
    public static function knownTier(?string $email): ?string
    {
        if (! $email) {
            return null;
        }

        return Appointment::whereNotNull('tier')->where('email_hash', Appointment::emailHash($email))
            ->latest('updated_at')->latest('id')->value('tier');
    }

    /** The owner changes a client's type; an unpaid appointment takes that type's fee and link. */
    public static function setTier(Appointment $a, string $tier): void
    {
        $a->update(['tier' => $tier]);

        if (static::reprice($a) && $a->status === 'booked') {
            static::tell($a, 'Your payment details have changed', 'The fee or payment link for your appointment has changed.');
        }
    }

    /** Applies the fee and link for the appointment's day and type, unless money has already moved. */
    private static function reprice(Appointment $a): bool
    {
        $service = $a->booking_service_id ? BookingService::find($a->booking_service_id) : null;

        if (! $service || $a->payment_status !== 'unpaid') {
            return false;
        }

        $a->fill($service->offer($a->tier ?? static::tiers()[0], $a->localStart()->dayOfWeek));
        $changed = $a->isDirty(['price_cents', 'payment_link']);
        $a->save();

        return $changed;
    }

    /** No other appointment or calendar entry at that time, ignoring public hours. */
    public static function isFree(CarbonImmutable $start, int $minutes, ?Appointment $moving = null): bool
    {
        $end = $start->addMinutes($minutes);

        try {
            $taken = static::taken($start->subDay(), $end->addDay(), $moving);
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        return ! static::clashes($start, $end, $taken);
    }

    public static function reschedule(Appointment $a, CarbonImmutable $start, bool $byOwner = false): bool
    {
        OutsideBookings::checkSquare($start);

        $moved = Cache::lock('booking', 60)->block(15, function () use ($a, $start, $byOwner) {
            if (! ($byOwner ? static::isFree($start, $a->minutes, $a) : static::isOpen($start, $a->minutes, $a))) {
                return false;
            }

            $a->update(['starts_at' => $start->utc(), 'ends_at' => $start->utc()->addMinutes($a->minutes), 'reminded_at' => null]);
            static::sync($a);
            static::reprice($a);

            return true;
        });

        if ($moved) {
            static::tell($a, 'Your appointment has moved', 'Your appointment has been moved.');
            static::tellOwner($a, 'Appointment moved');
        }

        return $moved;
    }

    public static function cancel(Appointment $a): void
    {
        $a->update(['status' => 'cancelled']);
        static::sync($a);
        static::tell($a, 'Your appointment is cancelled', 'Your appointment has been cancelled.');
        static::tellOwner($a, in_array($a->payment_status, ['paid', 'part_paid'], true) ? 'Cancelled: a payment may need refunding' : 'Appointment cancelled');
    }

    /** Clients may change their own appointment until the notice period starts. */
    public static function canChange(Appointment $a): bool
    {
        return $a->status === 'booked' && now()->addHours((int) static::setting('booking_cancel_hours'))->lt($a->starts_at);
    }

    /** A calendar outage must not lose a booking; the hourly task tries again. */
    public static function sync(Appointment $a): void
    {
        if (! GoogleCalendar::connected()) {
            return;
        }

        try {
            $a->status === 'cancelled' ? GoogleCalendar::delete($a) : GoogleCalendar::put($a);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * The other direction: a website booking moved or deleted inside Google Calendar is moved or
     * cancelled here too, and the client is told.
     */
    public static function pull(): void
    {
        if (! GoogleCalendar::connected()) {
            return;
        }

        foreach (Appointment::where('status', 'booked')->whereNotNull('google_event_id')->where('starts_at', '>', now())->get() as $a) {
            // The website moved it and Google has not heard yet: send it again, never read it back.
            if (! $a->calendar_starts_at?->equalTo($a->starts_at)) {
                static::sync($a);

                continue;
            }

            try {
                $event = GoogleCalendar::find($a->google_event_id);
            } catch (Throwable $e) {
                report($e);

                return;
            }

            if ($event && $event['cancelled']) {
                $a->update(['google_event_id' => null]);
                static::cancel($a);
            } elseif ($event && $event['starts_at'] && ! $event['starts_at']->equalTo($a->starts_at)) {
                $a->update(['starts_at' => $event['starts_at'], 'ends_at' => $event['ends_at'], 'calendar_starts_at' => $event['starts_at'],
                    'minutes' => (int) $event['starts_at']->diffInMinutes($event['ends_at']), 'reminded_at' => null]);
                static::reprice($a);
                static::tell($a, 'Your appointment has moved', 'Your appointment has been moved.');
                static::tellOwner($a, 'Appointment moved in Google Calendar');
            }
        }
    }

    public static function tell(Appointment $a, string $subject, string $lead): bool
    {
        if (! $a->email) {
            return true;
        }

        $lines = [$lead, '', $a->service_name.' ('.$a->minutes.' minutes)', $a->when(), 'Reference: '.$a->reference];

        // Shown only once the owner has entered an address.
        if ($a->status === 'booked' && ($address = trim((string) SiteSetting::get('contact_address')))) {
            $lines[] = 'Practice address, for in-person sessions: '.preg_replace('/\s*\R\s*/', ', ', $address);
        }

        if ($a->price_cents) {
            $lines[] = 'Fee: $'.number_format($a->price_cents / 100, 2).' CAD';
        }
        if ($a->paid_cents) {
            $lines[] = 'Received: $'.number_format($a->paid_cents / 100, 2).' CAD';
        }

        // E-transfers cannot be confirmed automatically, so the client is told exactly what to send.
        if ($a->status === 'booked' && $a->pay_with === 'etransfer' && $a->payment_status === 'unpaid') {
            array_push($lines, '', 'To pay by e-transfer:', trim((string) SiteSetting::get('etransfer_note')) ?: 'the practice will send you the details.',
                'Put your reference '.$a->reference.' in the message.');
        }

        if ($a->status === 'booked') {
            array_push($lines, '', 'View, change or cancel'.(Square::canPay($a) ? ', or pay online' : '').':', $a->manageUrl(), '', trim((string) SiteSetting::get('fees_cancel')));
        }

        array_push($lines, '', (string) SiteSetting::get('brand_name'));

        return static::send($a->email, $subject, implode("\n", $lines));
    }

    public static function tellOwner(Appointment $a, string $subject): void
    {
        if ($to = static::ownerEmail()) {
            static::send($to, $subject, $subject.": {$a->when()}\nReference: {$a->reference}\n\nDetails: ".route('admin.appointments'));
        }
    }

    public static function notify(string $to, string $subject, string $body): void
    {
        static::send($to, $subject, $body);
    }

    /** False only when a message sent now could not be delivered to the mail server. */
    private static function send(string $to, string $subject, string $body): bool
    {
        $send = function () use ($to, $subject, $body): bool {
            try {
                // Mail services throttle bursts, so a refused message gets a second try.
                retry(2, fn () => Mail::to($to)->send(new Notice($subject, $body)), 1500);
            } catch (Throwable $e) {
                report($e);
                // Shown on the dashboard, so a mail fault is not silent.
                SiteSetting::set('mail_failed_at', now()->toIso8601String(), 'booking');

                return false;
            }

            if (SiteSetting::get('mail_failed_at')) {
                SiteSetting::set('mail_failed_at', null, 'booking');
            }

            return true;
        };

        // A visitor should not wait for the mail server. Commands have no one waiting.
        if (app()->runningInConsole()) {
            return $send();
        }

        defer($send);

        return true;
    }

    /** Tells the owner about a booking made elsewhere. No names or titles are sent. */
    public static function announceOutside(string $source, CarbonInterface $start): void
    {
        if ($to = static::ownerEmail()) {
            $when = $start->setTimezone(static::timezone());
            static::send($to, $source === 'square' ? 'New Square appointment' : 'New booking in your calendar',
                'A new booking made outside the website is on '.$when->format('l, F j, Y \a\t g:i a').' ('.static::zoneLabel($when).").\n\n".route('admin.appointments'));
        }
    }

    /** Run every five minutes: reminders, calendar retries and news of outside bookings. */
    public static function housekeeping(): int
    {
        // Shows the owner that the server's scheduled task is alive.
        SiteSetting::set('scheduler_seen', now()->toIso8601String(), 'booking');

        // First, so nobody is reminded of a time that was changed in Google.
        static::pull();

        $sent = 0;
        $window = now()->addHours((int) static::setting('booking_reminder_hours'));

        foreach (Appointment::where('status', 'booked')->whereNull('reminded_at')->whereBetween('starts_at', [now(), $window])->get() as $a) {
            // A text goes once; a failed email is tried again on the next run.
            if (Cache::add('sms-reminder-'.$a->id.'-'.$a->starts_at->timestamp, true, now()->addDays(8))) {
                Sms::remind($a);
            }

            if (static::tell($a, 'Appointment reminder', 'A reminder of your appointment.')) {
                $a->update(['reminded_at' => now()]);
                $sent++;
            }
        }

        Appointment::where('status', 'booked')->whereNull('google_event_id')->where('starts_at', '>', now())->get()->each(fn ($a) => static::sync($a));
        Appointment::where('status', 'cancelled')->whereNotNull('google_event_id')->get()->each(fn ($a) => static::sync($a));
        OutsideBookings::sync();

        try {
            Square::sync();
        } catch (Throwable $e) {
            report($e);
        }

        return $sent;
    }
}
