<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\OutsideBooking;
use App\Models\SiteSetting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Throwable;

/**
 * Keeps a copy of bookings made away from this website: in the owner's Google Calendar (including
 * Google's booking page) and in Square Appointments. A plain Square payment link has no date or
 * time, so it cannot appear here.
 */
class OutsideBookings
{
    /**
     * Refreshes the copy. A source that cannot be read keeps what was stored.
     *
     * @return bool false when a connected source could not be read
     */
    public static function sync(): bool
    {
        $google = static::from('google', GoogleCalendar::connected(), function (CarbonImmutable $from, CarbonImmutable $to) {
            $ours = Appointment::whereNotNull('google_event_id')->pluck('google_event_id')->flip();
            $events = GoogleCalendar::events($from, $to);

            return [array_values(array_filter($events, fn ($e) => ! $ours->has($e['id']) && ! $e['free'])), true];
        });

        $square = static::from('square', Square::connected(), fn ($from, $to) => [Square::bookings($from, $to), true]);

        SiteSetting::set('outside_checked_at', now()->toIso8601String(), 'booking');
        SiteSetting::set('outside_failed', implode(' and ', array_keys(array_filter(['Google Calendar' => ! $google, 'Square' => ! $square]))) ?: null, 'booking');

        return $google && $square;
    }

    /** A quick look at Square around one time, just before it is taken. */
    public static function checkSquare(CarbonInterface $start): void
    {
        if (Square::connected()) {
            $from = CarbonImmutable::instance($start)->utc()->subDay();
            static::from('square', true, fn ($from, $to) => [Square::bookings($from, $to), true], $from, $from->addDays(2));
        }
    }

    /** For page views: reads again only when the stored copy is more than five minutes old. */
    public static function syncIfStale(): void
    {
        $checked = SiteSetting::get('outside_checked_at');

        if (! $checked || CarbonImmutable::parse($checked)->lt(now()->subMinutes(5))) {
            // Google is asked once per booking, so this runs after the page has been sent.
            defer(function () {
                Booking::pull();
                static::sync();
            });
        }
    }

    private static function from(string $source, bool $connected, callable $read, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): bool
    {
        if (! $connected) {
            OutsideBooking::where('source', $source)->delete();
            SiteSetting::set("outside_synced_$source", null, 'booking');

            return true;
        }

        // Only a read of the whole period counts as the first copy; the quick look before a booking does not.
        $whole = $from === null;
        $from ??= CarbonImmutable::now();
        $to ??= $from->addDays((int) Booking::setting('booking_max_days'));

        try {
            [$entries, $complete] = $read($from, $to);
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        // The first copy is silent, so an existing diary does not become a flood of email.
        $announce = (bool) SiteSetting::get("outside_synced_$source");

        foreach ($entries as $entry) {
            $row = OutsideBooking::firstOrNew(['source' => $source, 'external_id' => $entry['id']]);
            $new = ! $row->exists;
            $row->fill(['title' => $entry['title'], 'starts_at' => $entry['starts_at']->utc(), 'ends_at' => $entry['ends_at']->utc()])->save();

            if ($new && $announce) {
                Booking::announceOutside($source, $row->starts_at);
            }
        }

        if ($complete) {
            OutsideBooking::where('source', $source)->where('ends_at', '>', $from->utc())->where('starts_at', '<', $to->utc())
                ->whereNotIn('external_id', array_column($entries, 'id'))->delete();
        }

        if ($whole) {
            SiteSetting::set("outside_synced_$source", now()->toIso8601String(), 'booking');
        }

        return true;
    }
}
