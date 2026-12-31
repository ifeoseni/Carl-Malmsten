@extends('admin.layouts.admin')
@section('title', 'Appointments')

@php
    use App\Support\Booking;
    $zone = Booking::timezone();
    $methods = ['cash' => 'Cash', 'etransfer' => 'E-transfer', 'square' => 'Square'];
    $days = $appointments->getCollection()->groupBy(fn ($a) => $a->localStart()->format('Y-m-d'));
    $today = now($zone)->format('Y-m-d');
@endphp

@section('head')
<style>
    .summary { display: flex; flex-wrap: wrap; gap: 6px 24px; margin-bottom: 16px; }
    .summary b { font-size: 18px; margin-right: 6px; }
    .summary a { color: inherit; }
    .appts h3.day { font-size: 15px; margin: 24px 0 8px; }
    .appt { background: var(--surface); border: 1px solid var(--border-soft); border-radius: 10px; margin-bottom: 10px; box-shadow: 0 1px 2px var(--shadow-faint); }
    .appt.cancelled { background: var(--surface-soft); }
    .appt.cancelled .appt-time, .appt.cancelled .appt-who strong { text-decoration: line-through; }
    .appt-head { display: grid; grid-template-columns: 92px minmax(0, 1fr) auto; gap: 14px; padding: 14px 16px; align-items: start; }
    .appt-time { font-size: 17px; font-weight: 600; white-space: nowrap; }
    .appt-time small { display: block; font-size: 13px; font-weight: 400; color: var(--text-soft); }
    .appt-who strong { font-size: 16px; }
    .appt-who div { color: var(--text-soft); overflow-wrap: anywhere; }
    .appt-tags { display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; }
    .appt details { border-top: 1px solid var(--border-soft); }
    .appt summary, .appts .add > summary { cursor: pointer; padding: 11px 16px; font-weight: 600; color: var(--link); }
    .appt-actions { padding: 0 16px 6px; }
    .appt-actions form { display: flex; flex-wrap: wrap; gap: 8px; align-items: end; padding: 12px 0; }
    .appt-actions form + form { border-top: 1px solid var(--border-soft); }
    .appt-actions label, .appts .add label { display: grid; gap: 4px; font-size: 13px; font-weight: 600; }
    .appt-actions select, .appt-actions input[type=number] { width: auto; min-width: 140px; }
    .appts .add .fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 12px; padding: 4px 18px 18px; }
    .appts .add .wide { grid-column: 1 / -1; }
    @media (max-width: 600px) {
        .appt-head { grid-template-columns: minmax(0, 1fr); gap: 6px; }
        .appt-tags { justify-content: flex-start; }
    }
</style>
@endsection

@section('content')
<div class="appts">
    <div class="page-head">
        <h1 class="page">Appointments</h1>
        <div><a class="button {{ $show === 'upcoming' && ! $search ? 'button-primary' : '' }}" href="{{ route('admin.appointments') }}">Upcoming</a>
            <a class="button {{ $show === 'unpaid' && ! $search ? 'button-primary' : '' }}" href="{{ route('admin.appointments', ['show' => 'unpaid']) }}">Awaiting payment</a>
            <a class="button {{ $past ? 'button-primary' : '' }}" href="{{ route('admin.appointments', ['show' => 'past']) }}">Past</a></div>
    </div>
    <p class="summary">
        <span><b>{{ $stats['Today'] }}</b>today</span>
        <span><b>{{ $stats['Next 7 days'] }}</b>in the next 7 days</span>
        <a href="{{ route('admin.appointments', ['show' => 'unpaid']) }}"><b>{{ $stats['Awaiting payment'] }}</b>awaiting payment</a>
        <span class="desc" style="margin:0 0 0 auto">Times are {{ Booking::zoneLabel(now($zone)) }}.</span>
    </p>

    <form method="get" action="{{ route('admin.appointments') }}" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
        <input type="search" name="q" value="{{ $search }}" placeholder="Reference or email address" aria-label="Find an appointment" style="width:320px;max-width:100%">
        <button class="button">Find</button>@if($search)<a class="button" href="{{ route('admin.appointments') }}">Clear</a>@endif
    </form>

    @if($failed)<div class="notice error">{{ $failed }} could not be read just now, so bookings made there may be missing below. It is tried again automatically.</div>@endif

    <details class="postbox add" @if(request()->boolean('add') || ($errors->any() && old('name') !== null)) open @endif>
        <summary>Add an appointment</summary>
        @if($services->isEmpty())
            <div class="inside">Add your sessions under <a href="{{ route('admin.booking') }}">Booking Setup</a> first.</div>
        @else
            <form method="post" action="{{ route('admin.appointments.store') }}" class="fields">
                @csrf
                <label>Session <select name="service">@foreach($services as $s)<option value="{{ $s->id }}" @selected(old('service') == $s->id)>{{ $s->name }} ({{ $s->minutes }} min)</option>@endforeach</select></label>
                <label>Date and time <input type="datetime-local" name="start" required value="{{ old('start') }}"></label>
                <label>Client name <input type="text" name="name" required value="{{ old('name') }}"></label>
                <label>Email (for confirmation and reminder) <input type="email" name="email" value="{{ old('email') }}"></label>
                <label>Phone <input type="text" name="phone" value="{{ old('phone') }}"></label>
                <label>Client type <select name="tier"><option value="">Same as this client last time</option>@foreach(Booking::tiers() as $tier)<option @selected(old('tier') === $tier)>{{ $tier }}</option>@endforeach</select></label>
                @if(\App\Support\Sms::enabled())<label class="wide" style="display:block"><input type="checkbox" name="sms_ok" value="1" @checked(old('sms_ok'))> The client agreed to text reminders</label>@endif
                <div class="wide"><button class="button button-primary">Add appointment</button></div>
            </form>
        @endif
    </details>

    @forelse($days as $day => $list)
        <h3 class="day">{{ $day === $today ? 'Today · ' : '' }}{{ $list->first()->localStart()->format('l, F j, Y') }}</h3>
        @foreach($list as $a)
            <article class="appt {{ $a->status === 'cancelled' ? 'cancelled' : '' }}">
                <div class="appt-head">
                    <div class="appt-time">{{ $a->localStart()->format('g:i a') }}<small>{{ $a->minutes }} min</small></div>
                    <div class="appt-who">
                        <strong>{{ $a->name }}</strong>
                        <div>{{ $a->service_name }}@if($a->price_cents) · ${{ number_format($a->price_cents / 100, 2) }}@endif · {{ $a->tier ?? Booking::tiers()[0] }}</div>
                        <div>@if($a->email)<a href="mailto:{{ $a->email }}">{{ $a->email }}</a>@endif @if($a->phone) · <a href="tel:{{ $a->phone }}">{{ $a->phone }}</a>@endif</div>
                        <div>Ref {{ $a->reference }}
                            @if($a->payment_status === 'unpaid' && $a->pay_with) · plans to pay by {{ strtolower($methods[$a->pay_with] ?? $a->pay_with) }}@endif
                            @if($a->payment_method) · received ${{ number_format(($a->paid_cents ?? 0) / 100, 2) }}{{ $a->price_cents && $a->paid_cents !== $a->price_cents && $a->payment_status !== 'refunded' ? ' of a $'.number_format($a->price_cents / 100, 2).' fee' : '' }} by {{ strtolower($methods[$a->payment_method] ?? $a->payment_method) }}{{ $a->paid_at ? ' on '.$a->paid_at->setTimezone($zone)->format('M j') : '' }}@endif
                            @if($a->receipt_url) · <a href="{{ $a->receipt_url }}" target="_blank" rel="noreferrer">Square receipt ↗</a>@endif</div>
                    </div>
                    <div class="appt-tags">
                        <span class="pill {{ $a->status === 'cancelled' ? '' : 'live' }}">{{ ucfirst($a->status) }}</span>
                        <span class="pill {{ $a->payment_status === 'paid' ? 'live' : '' }}">{{ ucfirst(str_replace('_', ' ', $a->payment_status)) }}</span>
                    </div>
                </div>
                <details @if(session('open_appointment') === $a->id) open @endif>
                    <summary>Manage</summary>
                    <div class="appt-actions">
                        @if(in_array($a->payment_status, ['unpaid', 'part_paid']))
                            <form method="post" action="{{ route('admin.appointments.update', $a) }}">
                                @csrf @method('PUT')<input type="hidden" name="action" value="paid">
                                <label>Paid by <select name="method">@foreach($methods as $value => $label)<option value="{{ $value }}" @selected($value === $a->pay_with)>{{ $label }}</option>@endforeach</select></label>
                                <label>Amount <input type="number" step="0.01" min="0" name="amount" required value="{{ $a->price_cents ? number_format(max(0, $a->price_cents - (int) $a->paid_cents) / 100, 2, '.', '') : '' }}"></label>
                                <button class="button button-primary">Record payment</button>
                            </form>
                        @endif
                        @if(in_array($a->payment_status, ['paid', 'part_paid']))
                            <form method="post" action="{{ route('admin.appointments.update', $a) }}">@csrf @method('PUT')
                                <button class="button" name="action" value="refunded" onclick="return confirm('Record all of this money as returned? Send the refund itself in Square or your bank.')">Mark refunded</button>
                                <button class="button" name="action" value="unpaid" onclick="return confirm('Remove the payment record? Use this only for a mistake.')">Undo payment</button></form>
                        @endif
                        @if($a->payment_status === 'refunded')
                            <form method="post" action="{{ route('admin.appointments.update', $a) }}">@csrf @method('PUT')
                                <button class="button" name="action" value="unrefund" onclick="return confirm('Show this as paid again? Use this only if no refund was made.')">Undo refund</button></form>
                        @endif
                        @if($a->status === 'booked')
                            <form method="post" action="{{ route('admin.appointments.update', $a) }}">
                                @csrf @method('PUT')<input type="hidden" name="action" value="move">
                                <label>Move to <input type="datetime-local" name="start" required value="{{ session('open_appointment') === $a->id ? old('start') : '' }}"></label>
                                <button class="button">Move and tell client</button>
                            </form>
                            <form method="post" action="{{ route('admin.appointments.update', $a) }}">
                                @csrf @method('PUT')<input type="hidden" name="action" value="tier">
                                <label>Client type <select name="tier">@foreach(Booking::tiers() as $tier)<option @selected($tier === $a->tier)>{{ $tier }}</option>@endforeach</select></label>
                                <button class="button">Set client type</button>
                            </form>
                            <form method="post" action="{{ route('admin.appointments.update', $a) }}" onsubmit="return event.submitter.value !== 'cancel' || confirm('Cancel this appointment and tell the client?')">@csrf @method('PUT')
                                @if($a->starts_at->isPast())<button class="button" name="action" value="completed">Mark completed</button>@endif
                                <button class="button button-link-delete" name="action" value="cancel">Cancel appointment</button></form>
                        @endif
                    </div>
                </details>
            </article>
        @endforeach
    @empty
        <div class="postbox"><div class="inside">{{ $search ? 'Nothing found for “'.$search.'”.' : ($show === 'unpaid' ? 'Nothing is awaiting payment.' : 'No '.$show.' appointments.') }}</div></div>
    @endforelse
    @if($appointments->hasPages())
        <p style="margin:16px 0">@if($appointments->previousPageUrl())<a class="button" href="{{ $appointments->previousPageUrl() }}">← Previous</a>@endif
            @if($appointments->nextPageUrl())<a class="button" href="{{ $appointments->nextPageUrl() }}">Next →</a>@endif</p>
    @endif

    @if(count($outside))
        <div class="postbox" style="margin-top:20px">
            <h2>Booked outside this website</h2>
            <div class="inside">
                @foreach($outside as $entry)
                    <p>{{ $entry->starts_at->setTimezone($zone)->format('D M j, Y · g:i a') }} · {{ $entry->title }} <span class="pill">{{ ucfirst($entry->source) }}</span></p>
                @endforeach
                <p class="desc">Change these in Google Calendar or Square. Their times are blocked for online booking.</p>
            </div>
        </div>
    @endif
</div>
@endsection
