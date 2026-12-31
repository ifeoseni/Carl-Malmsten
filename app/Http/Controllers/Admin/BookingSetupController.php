<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AvailabilityHour;
use App\Models\BlockedPeriod;
use App\Models\BookingService;
use App\Models\ClientType;
use App\Models\SiteSetting;
use App\Support\Booking;
use App\Support\ExampleData;
use App\Support\GoogleCalendar;
use App\Support\Secrets;
use App\Support\Sms;
use App\Support\Square;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingSetupController extends Controller
{
    private const TEXT = ['booking_timezone', 'booking_buffer', 'booking_notice', 'booking_max_days', 'booking_step', 'booking_cancel_hours',
        'booking_reminder_hours', 'sms_sid', 'sms_from', 'sms_text', 'booking_notify_email', 'booking_event_title', 'etransfer_note', 'google_calendar_id', 'square_env', 'square_location'];

    public function show()
    {
        return view('admin.booking-setup', [
            'services' => BookingService::orderBy('order')->orderBy('id')->get(),
            'hours' => AvailabilityHour::orderBy('opens')->get()->groupBy('weekday'),
            'types' => ClientType::orderBy('order')->orderBy('id')->get(),
            'blocked' => BlockedPeriod::where('ends_at', '>', now())->orderBy('starts_at')->get(),
        ]);
    }

    public function example()
    {
        ExampleData::fill();

        return back()->with('success', 'Example data added. Replace it with your own before switching booking on.');
    }

    public function update(Request $request)
    {
        // A pasted link without "https://" is completed rather than refused.
        $secure = fn ($link) => trim((string) $link) === '' ? null : 'https://'.preg_replace('#^https?://#i', '', trim((string) $link));
        $request->merge(['services' => array_map(function ($row) use ($secure) {
            $row['payment_link'] = $secure($row['payment_link'] ?? '');
            // Untouched extra rows are dropped.
            $row['links'] = array_map(fn ($l) => array_merge($l, ['url' => $secure($l['url'] ?? '')]), array_filter($row['links'] ?? [],
                fn ($l) => trim((string) ($l['url'] ?? '')) !== '' || ($l['price'] ?? '') !== '' && ($l['price'] ?? null) !== null || ! empty($l['days'])));

            return $row;
        }, $request->input('services', []))]);
        if ($request->has('types')) {
            $request->merge(['types' => array_map(fn ($t) => array_merge($t, ['payment_link' => $secure($t['payment_link'] ?? '')]), $request->input('types'))]);
        }

        $data = $request->validate([
            'enabled' => 'nullable|boolean',
            'booking_timezone' => 'required|timezone:all',
            'booking_buffer' => 'required|integer|min:0|max:240',
            'booking_notice' => 'required|integer|min:0|max:720',
            'booking_max_days' => 'required|integer|min:1|max:365',
            'booking_step' => 'required|integer|min:5|max:240',
            'booking_cancel_hours' => 'required|integer|min:0|max:720',
            'booking_reminder_hours' => 'required|integer|min:1|max:168',
            'types.*.name' => 'nullable|required_with:types.*.price,types.*.payment_link|string|max:30|distinct:ignore_case',
            'types.*.price' => 'nullable|numeric|min:0|max:100000',
            'types.*.payment_link' => 'nullable|url:https|max:500',
            'types.*.note' => 'nullable|string|max:200',
            'types.*.order' => 'nullable|integer',
            'sms_sid' => ['nullable', 'regex:/^AC[0-9a-fA-F]{32}$/'],
            'sms_from' => ['nullable', 'regex:/^\+\d{8,15}$/'],
            'sms_token' => 'nullable|string|max:100',
            'sms_text' => 'nullable|string|max:160',
            'sms_test' => 'nullable|string|max:40',
            'booking_notify_email' => 'nullable|email',
            'services.*.links.*.tier' => 'required|string|max:30',
            'services.*.links.*.days' => 'nullable|array',
            'services.*.links.*.days.*' => 'integer|between:0,6',
            'services.*.links.*.price' => 'nullable|numeric|min:0|max:100000',
            'services.*.links.*.url' => 'nullable|url:https|max:500',
            'booking_event_title' => 'nullable|string|max:80',
            'etransfer_note' => 'nullable|string|max:300',
            'google_calendar_id' => 'nullable|string|max:200',
            'google_key' => 'nullable|string|max:5000',
            'square_env' => 'required|in:production,sandbox',
            'square_location' => 'nullable|string|max:60',
            'square_token' => 'nullable|string|max:200',
            'square_webhook_key' => 'nullable|string|max:200',
            'services.*.name' => 'nullable|required_with:services.*.price,services.*.payment_link,services.*.minutes|string|max:120',
            'services.*.minutes' => 'nullable|required_with:services.*.name|integer|min:5|max:480',
            'services.*.price' => 'nullable|numeric|min:0|max:100000',
            'services.*.payment_link' => 'nullable|url:https|max:500',
            'services.*.order' => 'nullable|integer',
            'hours.*.*.opens' => 'nullable|required_with:hours.*.*.closes|date_format:H:i',
            'hours.*.*.closes' => 'nullable|required_with:hours.*.*.opens|date_format:H:i|after:hours.*.*.opens',
            'block_from' => 'nullable|date|required_with:block_to',
            'block_to' => 'nullable|date|after:block_from|required_with:block_from',
            'unblock' => 'nullable|array',
        ], [
            'services.*.name.required_with' => 'A session is missing its name.',
            'services.*.minutes.required_with' => 'Enter how many minutes each session lasts.',
            'services.*.payment_link.url' => 'A Square payment link is not a valid web address.',
            'sms_sid.regex' => 'The Twilio Account SID starts with AC and is 34 characters.',
            'sms_from.regex' => 'Enter the sending number as +1 followed by ten digits, with no spaces.',
            'types.*.name.required_with' => 'A client type is missing its name.',
            'types.*.name.distinct' => 'Two client types have the same name.',
            'types.*.payment_link.url' => 'A client type has a payment link that is not a valid web address.',
            'services.*.links.*.url.url' => 'A Square payment link is not a valid web address.',
            'hours.*.*.opens.required_with' => 'Weekly hours: give both an opening and a closing time.',
            'hours.*.*.closes.required_with' => 'Weekly hours: give both an opening and a closing time.',
            'hours.*.*.closes.after' => 'Weekly hours: the closing time must be later than the opening time.',
        ]);

        foreach ($request->input('services', []) as $row) {
            $used = [];
            foreach ($row['links'] as $link) {
                if (empty($link['url']) && ($link['price'] ?? '') === '') {
                    throw ValidationException::withMessages(['services' => 'Each extra row needs a payment link or a fee.']);
                }
                foreach ($link['days'] ?? ['any'] as $day) {
                    if (isset($used[$link['tier']][$day])) {
                        throw ValidationException::withMessages(['services' => 'Two rows cover the same client type and day. Keep one of them.']);
                    }
                    $used[$link['tier']][$day] = true;
                }
            }
        }

        if (! empty($data['google_key'])) {
            $key = json_decode($data['google_key'], true);
            if (empty($key['client_email']) || empty($key['private_key'])) {
                throw ValidationException::withMessages(['google_key' => 'Paste the whole JSON key file of the Google service account.']);
            }
        }

        $otherAccount = ! empty($data['square_token']) || $data['square_env'] !== (SiteSetting::get('square_env') ?: 'production');

        if ($otherAccount && ($data['square_location'] ?? null) === SiteSetting::get('square_location')) {
            $data['square_location'] = null;
        }

        DB::transaction(function () use ($request, $data) {
            foreach (self::TEXT as $key) {
                SiteSetting::set($key, $data[$key] ?? null, 'booking');
            }
            foreach (['google_key', 'square_token', 'square_webhook_key', 'sms_token'] as $key) {
                if ($request->boolean("remove_$key")) {
                    Secrets::set($key, null);
                } elseif (! empty($data[$key])) {
                    Secrets::set($key, trim($data[$key]));
                }
            }

            foreach ($request->input('services', []) as $id => $row) {
                $service = is_numeric($id) ? BookingService::find($id) : new BookingService;
                if (! $service || (! is_numeric($id) && empty($row['name']))) {
                    continue;
                }
                if (! empty($row['delete']) || empty($row['name'])) {
                    $service->delete();

                    continue;
                }
                $service->fill([
                    'name' => $row['name'], 'minutes' => $row['minutes'],
                    'price_cents' => isset($row['price']) && $row['price'] !== '' ? (int) round($row['price'] * 100) : null,
                    'payment_link' => $row['payment_link'] ?? null, 'order' => (int) ($row['order'] ?? 0), 'is_active' => ! empty($row['is_active']),
                    'links' => array_values(array_map(fn ($l) => [
                        'tier' => $l['tier'], 'days' => array_values(array_map('intval', $l['days'] ?? [])),
                        'price_cents' => ($l['price'] ?? '') !== '' && $l['price'] !== null ? (int) round($l['price'] * 100) : null,
                        'url' => $l['url'],
                    ], $row['links'] ?? [])),
                ])->save();
            }

            $this->saveClientTypes($request->input('types', []));

            AvailabilityHour::query()->delete();
            foreach ($request->input('hours', []) as $weekday => $ranges) {
                foreach ($ranges as $range) {
                    if (! empty($range['opens']) && ! empty($range['closes']) && $range['closes'] > $range['opens']) {
                        AvailabilityHour::create(['weekday' => (int) $weekday] + $range);
                    }
                }
            }

            BlockedPeriod::whereKey($data['unblock'] ?? [])->delete();
            if (! empty($data['block_from'])) {
                $tz = Booking::timezone();
                BlockedPeriod::create([
                    'starts_at' => CarbonImmutable::parse($data['block_from'], $tz)->utc(),
                    'ends_at' => CarbonImmutable::parse($data['block_to'], $tz)->utc(),
                ]);
            }
        });

        // Switching on without anything to book would leave visitors at a dead end.
        $ready = BookingService::where('is_active', true)->exists() && AvailabilityHour::exists();
        SiteSetting::set('booking_enabled', $request->boolean('enabled') && $ready ? '1' : '0', 'booking');

        if ($request->boolean('enabled') && ! $ready) {
            return back()->withErrors(['enabled' => 'Saved, but booking stays off until there is at least one visible session and some opening hours.']);
        }

        if (! empty($data['sms_test']) && ! (($to = Sms::number($data['sms_test'])) && Sms::send($to, 'Test message from your website.'))) {
            return back()->withErrors(['sms_test' => 'Saved, but the test text was not sent. Check the SID, token, sending number and the test number.']);
        }

        if ($problem = $this->findSquareLocation()) {
            return back()->withErrors(['square_token' => 'Saved, but '.$problem]);
        }

        if (GoogleCalendar::connected()) {
            try {
                GoogleCalendar::busy(CarbonImmutable::now(), CarbonImmutable::now()->addDay());
            } catch (Throwable $e) {
                report($e);

                return back()->withErrors(['google_calendar_id' => 'Saved, but Google Calendar could not be read. Check the key, the calendar ID and the sharing.']);
            }
        }

        // Blocking time does not cancel anyone, so the owner is told who is still booked in it.
        $clashes = empty($data['block_from']) ? collect() : Appointment::where('status', 'booked')
            ->where('starts_at', '<', CarbonImmutable::parse($data['block_to'], Booking::timezone())->utc())
            ->where('ends_at', '>', CarbonImmutable::parse($data['block_from'], Booking::timezone())->utc())
            ->orderBy('starts_at')->get();

        $saved = back()->with('success', 'Booking settings saved.'.(Booking::enabled() ? ' Online booking is on.' : ' Online booking is off.'));

        return $clashes->isEmpty() ? $saved : $saved->withErrors(['block_from' => 'Time off saved, but clients are still booked in it: '
            .$clashes->map(fn ($a) => $a->when().' (ref '.$a->reference.')')->implode('; ').'. Move or cancel them under Appointments.']);
    }

    /** With a token but no location yet, asks Square for one, which also proves the token works. */
    private function findSquareLocation(): ?string
    {
        if (! Secrets::get('square_token') || SiteSetting::get('square_location')) {
            return null;
        }

        try {
            $locations = Square::locations();
        } catch (Throwable $e) {
            report($e);

            return 'Square did not accept that access token. Check it, and that Mode matches it (Sandbox or Live).';
        }

        // The website charges in Canadian dollars.
        $location = collect($locations)->first(fn ($l) => ($l['status'] ?? '') === 'ACTIVE' && ($l['currency'] ?? '') === 'CAD');

        if (! $location) {
            return 'that Square account has no active Canadian (CAD) location.';
        }

        SiteSetting::set('square_location', $location['id'], 'booking');

        return null;
    }

    /** Renaming a type carries its appointments and per-day rows with it. */
    private function saveClientTypes(array $rows): void
    {
        foreach ($rows as $id => $row) {
            $type = is_numeric($id) ? ClientType::find($id) : new ClientType;
            $name = trim((string) ($row['name'] ?? ''));

            if (! $type || (! $type->exists && $name === '')) {
                continue;
            }
            if (! empty($row['delete']) || $name === '') {
                // The last type stays: new clients need one.
                if (ClientType::count() > 1) {
                    $type->delete();
                }

                continue;
            }

            $old = $type->name;
            $type->fill([
                'name' => $name, 'note' => $row['note'] ?? null, 'order' => (int) ($row['order'] ?? 0),
                'price_cents' => ($row['price'] ?? '') !== '' && $row['price'] !== null ? (int) round($row['price'] * 100) : null,
                'payment_link' => $row['payment_link'] ?? null,
            ])->save();

            if ($old && $old !== $name) {
                Appointment::where('tier', $old)->update(['tier' => $name]);
                foreach (BookingService::all() as $service) {
                    $service->update(['links' => array_map(fn ($l) => $l['tier'] === $old ? array_merge($l, ['tier' => $name]) : $l, $service->links ?? [])]);
                }
            }
        }
    }
}
