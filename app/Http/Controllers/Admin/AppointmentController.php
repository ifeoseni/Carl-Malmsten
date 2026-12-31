<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\BookingService;
use App\Models\OutsideBooking;
use App\Models\SiteSetting;
use App\Support\Booking;
use App\Support\OutsideBookings;
use App\Support\Payments;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $show = in_array($request->query('show'), ['past', 'unpaid'], true) ? $request->query('show') : 'upcoming';
        $past = $show === 'past';
        $search = trim((string) $request->query('q'));
        $appointments = Appointment::query()
            // A search looks everywhere. Names are encrypted, so it goes by reference or email.
            ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('reference', strtoupper($search))->orWhere('email_hash', Appointment::emailHash($search)))->orderByDesc('starts_at'))
            ->when(! $search && $past, fn ($q) => $q->where('starts_at', '<', now())->orderByDesc('starts_at'))
            ->when(! $search && $show === 'upcoming', fn ($q) => $q->where('starts_at', '>=', now()->subDay())->orderBy('starts_at'))
            ->when(! $search && $show === 'unpaid', fn ($q) => $q->where('status', '!=', 'cancelled')->whereIn('payment_status', ['unpaid', 'part_paid'])->orderBy('starts_at'))
            ->paginate(25)->withQueryString();
        $services = BookingService::where('is_active', true)->orderBy('order')->get();

        if (! $past) {
            OutsideBookings::syncIfStale();
        }
        $failed = $past ? null : SiteSetting::get('outside_failed');
        $booked = fn () => Appointment::where('status', 'booked');
        $today = CarbonImmutable::now(Booking::timezone())->startOfDay();
        $stats = [
            'Today' => $booked()->whereBetween('starts_at', [$today->utc(), $today->endOfDay()->utc()])->count(),
            'Next 7 days' => $booked()->whereBetween('starts_at', [now(), now()->addWeek()])->count(),
            'Awaiting payment' => Appointment::where('status', '!=', 'cancelled')->whereIn('payment_status', ['unpaid', 'part_paid'])->count(),
        ];
        $outside = $past ? [] : OutsideBooking::where('ends_at', '>=', now())->orderBy('starts_at')->limit(200)->get();

        return view('admin.appointments', compact('appointments', 'services', 'past', 'show', 'search', 'outside', 'failed', 'stats'));
    }

    /** An appointment the owner arranged by phone or email. It blocks the time online too. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'service' => 'required|exists:booking_services,id', 'start' => 'required|date',
            'name' => 'required|string|max:120', 'email' => 'nullable|email|max:200', 'phone' => 'nullable|string|max:40',
            'tier' => ['nullable', Rule::in(Booking::tiers())],
        ]);
        $service = BookingService::findOrFail($data['service']);
        try {
            $appointment = Booking::book($service, CarbonImmutable::parse($data['start'], Booking::timezone()),
                ['name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null, 'tier' => $data['tier'] ?? null, 'sms_ok' => $request->boolean('sms_ok')], byOwner: true);
        } catch (LockTimeoutException $e) {
            report($e);
            $appointment = null;
        }

        return $appointment
            ? back()->with('success', 'Appointment added.')
            : back()->withInput()->withErrors(['start' => 'That time clashes with another entry, or the calendar could not be checked.']);
    }

    public function update(Request $request, Appointment $appointment)
    {
        $action = $request->validate(['action' => ['required', Rule::in(['paid', 'unpaid', 'refunded', 'unrefund', 'cancel', 'move', 'completed', 'tier'])]])['action'];

        // The page may be out of date: the client can cancel while it is open.
        $allowed = match ($action) {
            'tier', 'move', 'cancel' => $appointment->status === 'booked',
            'completed' => $appointment->status === 'booked' && $appointment->starts_at->isPast(),
            default => true,
        };

        // Keeps the row that was being worked on open if something is refused.
        $request->session()->flash('open_appointment', $appointment->id);

        if (! $allowed) {
            return back()->withErrors(['start' => 'That is no longer possible for this appointment. The page has been refreshed.']);
        }

        if ($action === 'tier') {
            Booking::setTier($appointment, $request->validate(['tier' => ['required', Rule::in(Booking::tiers())]])['tier']);
        } elseif ($action === 'move') {
            $start = CarbonImmutable::parse($request->validate(['start' => 'required|date'])['start'], Booking::timezone());

            try {
                $moved = Booking::reschedule($appointment, $start, byOwner: true);
            } catch (LockTimeoutException $e) {
                report($e);
                $moved = false;
            }

            if (! $moved) {
                return back()->withErrors(['start' => 'That time clashes with another entry, or the calendar could not be checked.']);
            }
        } elseif ($action === 'paid') {
            $data = $request->validate(['method' => ['required', Rule::in(['cash', 'etransfer', 'square'])], 'amount' => 'required|numeric|min:0.01|max:100000']);
            Payments::record($appointment, $data['method'], (int) round($data['amount'] * 100));
        } elseif ($action === 'unpaid') {
            Payments::voidAll($appointment);
        } elseif ($action === 'unrefund') {
            Payments::unrefundAll($appointment);
        } elseif ($action === 'refunded') {
            Payments::refundAll($appointment);
        } elseif ($action === 'cancel') {
            Booking::cancel($appointment);
        } else {
            $appointment->update(['status' => 'completed']);
        }

        return back()->with('success', 'Appointment updated.');
    }
}
