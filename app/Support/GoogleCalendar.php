<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\SiteSetting;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Two-way sync through a Google service account. The owner shares one calendar with the
 * account's address; no Google password is ever given to the website or the developer.
 */
class GoogleCalendar
{
    private const API = 'https://www.googleapis.com/calendar/v3';

    public static function connected(): bool
    {
        return (bool) SiteSetting::get('google_calendar_id') && (bool) Secrets::get('google_key');
    }

    /**
     * Times already taken in the calendar.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    public static function busy(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $id = SiteSetting::get('google_calendar_id');
        $response = static::client()->post(self::API.'/freeBusy', [
            'timeMin' => $from->toIso8601String(), 'timeMax' => $to->toIso8601String(), 'items' => [['id' => $id]],
        ])->throw()->json('calendars');

        // Google answers 200 even when the calendar cannot be read; treating that as "free" would double book.
        if (! isset($response[$id]) || ! empty($response[$id]['errors'])) {
            throw new RuntimeException('Google Calendar could not be read. Check that it is shared with the service account.');
        }

        return array_map(fn ($b) => [CarbonImmutable::parse($b['start']), CarbonImmutable::parse($b['end'])], $response[$id]['busy'] ?? []);
    }

    /** @return list<array{id: string, title: string, starts_at: CarbonImmutable, ends_at: CarbonImmutable, free: bool}> */
    public static function events(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $url = self::API.'/calendars/'.rawurlencode(SiteSetting::get('google_calendar_id')).'/events';
        $query = ['timeMin' => $from->toIso8601String(), 'timeMax' => $to->toIso8601String(), 'singleEvents' => 'true', 'orderBy' => 'startTime', 'maxResults' => 2500];
        $items = [];

        do {
            $response = static::client()->get($url, $query)->throw();
            array_push($items, ...$response->json('items', []));
        } while ($query['pageToken'] = $response->json('nextPageToken'));

        return array_values(array_map(fn ($e) => [
            'id' => $e['id'],
            'title' => $e['summary'] ?? 'Busy',
            // An all-day entry has a date only, which means that day on the practice's clock.
            'starts_at' => CarbonImmutable::parse($e['start']['dateTime'] ?? $e['start']['date'], Booking::timezone()),
            'ends_at' => CarbonImmutable::parse($e['end']['dateTime'] ?? $e['end']['date'] ?? $e['start']['dateTime'] ?? $e['start']['date'], Booking::timezone()),
            'free' => ($e['transparency'] ?? '') === 'transparent',
        ], array_filter($items, fn ($e) => ($e['status'] ?? '') !== 'cancelled' && isset($e['start']))));
    }

    /** Creates or moves the calendar entry. The title carries a reference, not the client's name. */
    public static function put(Appointment $appointment): void
    {
        $event = [
            'summary' => str_replace('{ref}', $appointment->reference, SiteSetting::get('booking_event_title') ?: 'Appointment {ref}'),
            'start' => ['dateTime' => $appointment->starts_at->toIso8601String()],
            'end' => ['dateTime' => $appointment->ends_at->toIso8601String()],
        ];
        $url = self::API.'/calendars/'.rawurlencode(SiteSetting::get('google_calendar_id')).'/events';

        if ($appointment->google_event_id) {
            static::client()->patch($url.'/'.rawurlencode($appointment->google_event_id), $event)->throw();
            $appointment->update(['calendar_starts_at' => $appointment->starts_at]);

            return;
        }

        $appointment->update(['google_event_id' => static::client()->post($url, $event)->throw()->json('id'), 'calendar_starts_at' => $appointment->starts_at]);
    }

    /**
     * One entry as it now stands, or null when this calendar does not know it. A deleted entry is
     * still returned, marked cancelled, so a wrong calendar ID is never mistaken for a deletion.
     *
     * @return array{cancelled: bool, starts_at: ?CarbonImmutable, ends_at: ?CarbonImmutable}|null
     */
    public static function find(string $eventId): ?array
    {
        $response = static::client()->get(self::API.'/calendars/'.rawurlencode(SiteSetting::get('google_calendar_id')).'/events/'.rawurlencode($eventId));

        if ($response->status() === 404) {
            return null;
        }
        $event = $response->throw()->json();
        $time = fn (string $key) => isset($event[$key]['dateTime']) ? CarbonImmutable::parse($event[$key]['dateTime'])->utc() : null;

        return ['cancelled' => ($event['status'] ?? '') === 'cancelled', 'starts_at' => $time('start'), 'ends_at' => $time('end')];
    }

    public static function delete(Appointment $appointment): void
    {
        if (! $appointment->google_event_id) {
            return;
        }

        $response = static::client()->delete(self::API.'/calendars/'.rawurlencode(SiteSetting::get('google_calendar_id')).'/events/'.rawurlencode($appointment->google_event_id));

        // Already removed by hand is fine.
        if (! in_array($response->status(), [404, 410], true)) {
            $response->throw();
        }

        $appointment->update(['google_event_id' => null]);
    }

    private static function client(): PendingRequest
    {
        return Http::withToken(static::token())->timeout(10)->acceptJson();
    }

    private static function token(): string
    {
        $key = json_decode((string) Secrets::get('google_key'), true);

        return Cache::remember('google-token:'.md5($key['client_email'] ?? ''), 3000, function () use ($key) {
            $encode = fn (string $data) => rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
            $claims = [
                'iss' => $key['client_email'] ?? '', 'scope' => 'https://www.googleapis.com/auth/calendar',
                'aud' => 'https://oauth2.googleapis.com/token', 'iat' => time(), 'exp' => time() + 3600,
            ];
            $unsigned = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode(json_encode($claims));

            if (! openssl_sign($unsigned, $signature, $key['private_key'] ?? '', OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('The Google key file is not valid.');
            }

            return Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $unsigned.'.'.$encode($signature),
            ])->throw()->json('access_token');
        });
    }
}
