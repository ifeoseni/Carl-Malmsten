<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\BookingService;
use App\Support\Booking;
use App\Support\Site;
use App\Support\Sms;
use App\Support\Square;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Site::bookingLinks(), 404);
        $services = BookingService::where('is_active', true)->orderBy('order')->orderBy('id')->get();
        // old() keeps the choice when a form comes back with an error.
        $wanted = (string) ($request->query('session') ?? old('service'));
        $service = $services->first(fn ($s) => $s->key() === $wanted) ?? ($services->count() === 1 ? $services->first() : null);
        [$slots, $unavailable] = $service ? $this->open($service->minutes) : [[], false];
        $date = $this->day($slots, (string) ($request->query('day') ?? substr((string) old('start'), 0, 10)));

        return view('site.book', compact('services', 'service', 'slots', 'date', 'unavailable'));
    }

    public function store(Request $request)
    {
        abort_unless(Booking::enabled(), 404);
        $data = $request->validate([
            'service' => 'required|string|max:200',
            'start' => 'required|date',
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:200',
            'phone' => 'nullable|string|max:40',
            'pay_with' => 'nullable|in:square,etransfer,cash',
            'sms_ok' => 'nullable|boolean',
            'consent' => 'accepted',
            'website' => 'prohibited', // Honeypot: people never see this field.
        ], ['start.required' => 'Choose a time.', 'consent.accepted' => 'Please tick the box to agree before booking.']);

        $service = BookingService::where('is_active', true)->get()->first(fn ($s) => $s->key() === $data['service']);
        abort_unless($service, 404);

        // Booking needs no sign-in, so one address cannot hold the diary and a script cannot mail strangers without end.
        $held = Appointment::where('status', 'booked')->where('payment_status', 'unpaid')->where('starts_at', '>', now())
            ->where('email_hash', Appointment::emailHash($data['email']))->count();

        $visitor = 'booked:'.$request->ip();

        if ($held >= 6 || RateLimiter::tooManyAttempts($visitor, 5) || RateLimiter::tooManyAttempts('book-all', 30)) {
            return back()->withInput()->withErrors(['start' => 'We cannot take this booking online just now. Please contact the practice.']);
        }
        try {
            $appointment = Booking::book($service, CarbonImmutable::parse($data['start']), ['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'pay_with' => $data['pay_with'] ?? null,
                'sms_ok' => Sms::enabled() && $request->boolean('sms_ok')]);
        } catch (Throwable $e) {
            report($e);
            $appointment = null;
        }

        if (! $appointment) {
            return back()->withInput()->withErrors(['start' => 'That time is no longer available. Please choose another.']);
        }

        // Only real bookings count, so failed tries by one person cannot close booking for everyone.
        RateLimiter::hit($visitor, 3600);
        RateLimiter::hit('book-all', 3600);

        return redirect()->to($appointment->manageUrl())->with('status', 'Your appointment is confirmed. We have emailed you the details.');
    }

    public function manage(Request $request, string $reference, string $token)
    {
        $appointment = $this->find($reference, $token);
        $canChange = Booking::canChange($appointment);
        [$slots] = $canChange ? $this->open($appointment->minutes, $appointment) : [[]];

        $date = $this->day($slots, (string) $request->query('day'));

        return response()->view('site.booking-manage', compact('appointment', 'canChange', 'slots', 'date'))
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    /** A calendar file for the client's own device. It names no practice or service. */
    public function calendar(string $reference, string $token)
    {
        $a = $this->find($reference, $token);
        $utc = fn ($time) => $time->copy()->utc()->format('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//booking//EN', 'BEGIN:VEVENT', 'UID:'.$a->reference.'@booking', 'DTSTAMP:'.$utc(now()),
            'DTSTART:'.$utc($a->starts_at), 'DTEND:'.$utc($a->ends_at), 'SUMMARY:Appointment '.$a->reference, 'END:VEVENT', 'END:VCALENDAR'];

        return response(implode("\r\n", $lines)."\r\n", 200, ['Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="appointment.ics"', 'Cache-Control' => 'no-store']);
    }

    public function cancel(string $reference, string $token)
    {
        $appointment = $this->find($reference, $token);

        if (! Booking::canChange($appointment)) {
            return redirect()->to($appointment->manageUrl())->withErrors(['start' => 'This appointment can no longer be changed online. Please contact the practice.']);
        }

        Booking::cancel($appointment);

        return redirect()->to($appointment->manageUrl())->with('status', 'Your appointment is cancelled.');
    }

    public function reschedule(Request $request, string $reference, string $token)
    {
        $appointment = $this->find($reference, $token);
        $data = $request->validate(['start' => 'required|date']);

        try {
            $moved = Booking::canChange($appointment) && Booking::reschedule($appointment, CarbonImmutable::parse($data['start']));
        } catch (Throwable $e) {
            report($e);
            $moved = false;
        }

        if (! $moved) {
            return redirect()->to($appointment->manageUrl())->withErrors(['start' => 'That change is not available. Please choose another time or contact the practice.']);
        }

        return redirect()->to($appointment->manageUrl())->with('status', 'Your appointment has been moved.');
    }

    public function pay(string $reference, string $token)
    {
        $appointment = $this->find($reference, $token);
        abort_unless(Square::canPay($appointment), 404);
        $url = Square::checkoutUrl($appointment);

        return $url ? redirect()->away($url, 303) : redirect()->to($appointment->manageUrl())->withErrors(['start' => 'Online payment is not available just now.']);
    }

    public function webhook(Request $request)
    {
        abort_unless(Square::signed($request->getContent(), $request->header('x-square-hmacsha256-signature')), 403);
        Square::apply($request->json()->all());

        return response()->noContent();
    }

    private function find(string $reference, string $token): Appointment
    {
        $appointment = Appointment::where('reference', $reference)->firstOrFail();
        abort_unless(hash_equals($appointment->token, $token), 404);

        return $appointment;
    }

    /** The asked-for day if it has open times, otherwise the first that does. */
    private function day(array $slots, string $wanted): ?string
    {
        return isset($slots[$wanted]) ? $wanted : array_key_first($slots);
    }

    /** @return array{0: array, 1: bool} times, and whether the calendar could not be checked */
    private function open(int $minutes, ?Appointment $moving = null): array
    {
        try {
            return [Booking::slots($minutes, $moving), false];
        } catch (Throwable $e) {
            report($e);

            return [[], true];
        }
    }
}
