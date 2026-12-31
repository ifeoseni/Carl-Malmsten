<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** The single booking pathway used by every "Book a Session" button. */
class Site
{
    /**
     * The booking links the admin filled in. Only https addresses are ever shown.
     *
     * @return list<array{label: string, url: string}>
     */
    public static function bookingLinks(): array
    {
        // Every button opens this site's booking page, which offers the ways to book and pay.
        return Booking::enabled() || static::outsideLinks() ? [['label' => 'Book online', 'url' => route('book')]] : [];
    }

    /**
     * Booking pages elsewhere (Google Calendar, Square), listed on the booking page.
     *
     * @return list<array{label: string, url: string}>
     */
    public static function outsideLinks(): array
    {
        $links = json_decode((string) SiteSetting::get('booking_links'), true);

        // A single link saved before there could be several.
        if (! is_array($links)) {
            $links = [['label' => '', 'url' => SiteSetting::get('booking_url')]];
        }

        return collect($links)
            ->map(fn ($link) => ['label' => trim((string) ($link['label'] ?? '')), 'url' => trim((string) ($link['url'] ?? ''))])
            ->filter(fn ($link) => str_starts_with(strtolower($link['url']), 'https://'))
            ->values()->all();
    }

    /**
     * Google's booking page inside this site, when one of the links is an appointment schedule.
     */
    public static function calendarEmbed(): ?string
    {
        foreach (static::outsideLinks() as $link) {
            if (preg_match('#^https://calendar\.google\.com/calendar/(?:u/\d+/)?appointments/(?:schedules/)?([\w-]+)#', static::fullAddress($link['url']), $m)) {
                return 'https://calendar.google.com/calendar/appointments/schedules/'.$m[1].'?gv=true';
            }
        }

        return null;
    }

    /** Google's short links cannot be framed, so they are followed once to the address behind them. */
    private static function fullAddress(string $url): string
    {
        if (! str_starts_with($url, 'https://calendar.app.google/')) {
            return $url;
        }

        $key = 'gcal-link:'.md5($url);

        if (($full = Cache::get($key)) === null) {
            try {
                $full = (string) Http::withoutRedirecting()->timeout(4)->get($url)->header('Location');
            } catch (Throwable $e) {
                report($e);
                $full = '';
            }
            // A failure is retried soon; until then the page keeps its button.
            Cache::put($key, $full, $full === '' ? now()->addMinutes(5) : now()->addDay());
        }

        return $full ?: $url;
    }

    public static function bookLink(): string
    {
        $links = static::bookingLinks();

        // One link: go straight there. Several: let the visitor choose on Fees & Booking.
        return count($links) === 1 ? $links[0]['url'] : route('fees').'#book';
    }
}
